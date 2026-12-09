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
            // The confirmation is not complete unless both customer PDFs are attached.
            // Let PDF errors reach the outer handler so the notice stays queued for retry.
            $attachments = $this->customerTaxInvoiceService->emailAttachments($bookingId, $language);
            $html = $this->customerTaxInvoiceService->emailHtml($bookingId, $language, true);
            $inlineImages = [];
            try {
                $inlineImages = $this->customerTaxInvoiceService->emailInlineImages($bookingId);
            } catch (\Throwable $imageError) {
                // QR preview is optional; an unavailable GD extension must not block the PDFs.
                logger()->warning('Booking confirmation QR preview could not be generated.', [
                    'booking_id' => $bookingId,
                    'message' => $imageError->getMessage(),
                ]);
            }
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
