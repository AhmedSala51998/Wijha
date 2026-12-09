<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;

#[Scoped]
final class BookingConfirmationDeliveryService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly CustomerTaxInvoiceService $customerTaxInvoiceService,
        private readonly MailerService $mailerService,
    ) {}

    /** Deliver the paid booking notice immediately; the scheduled worker remains the retry path. */
    public function deliver(int $bookingId): void
    {
        $notice = $this->connection->table('notification_outbox')
            ->where('booking_id', $bookingId)
            ->where('event_key', 'paid-'.$bookingId)
            ->where('status', 'queued')
            ->where('attempts', '<', 5)
            ->first();
        if (! $notice) {
            return;
        }

        // Atomic claim prevents the scheduled worker from sending the same notice at once.
        $claimed = $this->connection->table('notification_outbox')
            ->where('id', $notice->id)
            ->where('status', 'queued')
            ->update([
                'status' => 'sending',
                'attempts' => $this->connection->raw('attempts+1'),
            ]);
        if ($claimed !== 1) {
            return;
        }

        try {
            $language = str_contains((string) $notice->body, 'lang=en') ? 'en' : 'ar';
            $attachments = [];
            $attachmentsIncluded = true;
            try {
                $attachments = $this->customerTaxInvoiceService->emailAttachments($bookingId, $language);
            } catch (\Throwable $attachmentError) {
                $attachmentsIncluded = false;
                error_log('Booking confirmation PDFs could not be created; sending the email with document links: '
                    .$attachmentError->getMessage());
            }
            $html = $this->customerTaxInvoiceService->emailHtml($bookingId, $language, $attachmentsIncluded);
            $inlineImages = $this->customerTaxInvoiceService->emailInlineImages($bookingId);
            $this->mailerService->sendTravelEmail(
                (string) $notice->email,
                (string) $notice->subject,
                $html,
                $attachments,
                $inlineImages,
            );
            $this->connection->table('notification_outbox')->where('id', $notice->id)->update([
                'status' => 'sent',
                'last_error' => null,
                'sent_at' => $this->connection->raw('NOW()'),
            ]);
        } catch (\Throwable $error) {
            $this->connection->table('notification_outbox')->where('id', $notice->id)->update([
                'status' => 'queued',
                'last_error' => mb_substr($error->getMessage(), 0, 300),
            ]);
            logger()->error('Immediate booking confirmation email failed; scheduled retry remains queued.', [
                'booking_id' => $bookingId,
                'message' => $error->getMessage(),
            ]);
        }
    }
}
