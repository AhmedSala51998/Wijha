<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Mail\MailManager;
use Illuminate\Mail\Message;

#[Scoped]
final class MailerService
{
    public function __construct(
        private readonly MailManager $mail,
        private readonly ResetEmailTemplateService $resetEmailTemplateService,
        private readonly Repository $config,
    ) {}

    /** Send a password reset message through an authenticated SMTP server. */
    public function sendResetEmail(string $to, string $code): void
    {
        $this->sendTravelEmail(
            $to,
            'رمز استعادة كلمة المرور | وجهة',
            $this->resetEmailTemplateService->resetEmailHtml($code)
        );
    }

    public function sendTravelEmail(
        string $to,
        string $subject,
        string $html,
        array $attachments = [],
        array $inlineImages = [],
    ): void
    {
        $smtp = $this->config->get('mail.mailers.smtp');
        $from = $this->config->get('mail.from.address');
        if (! $smtp['host'] || ! $smtp['username'] || ! $smtp['password']
            || ! filter_var($from, FILTER_VALIDATE_EMAIL)
            || ! filter_var($to, FILTER_VALIDATE_EMAIL)
            || ! in_array($smtp['security'], ['tls', 'ssl'], true)
            || $smtp['port'] < 1 || $smtp['port'] > 65535) {
            throw new \RuntimeException('SMTP is not configured');
        }
        if (! preg_match('/^[a-z0-9.-]+$/i', $smtp['host'])) {
            throw new \RuntimeException('Invalid SMTP host');
        }
        $this->mail->mailer('smtp')->html($html, function (Message $message) use (
            $from,
            $to,
            $subject,
            $html,
            $attachments,
            $inlineImages,
        ) {
            $message->from($from, 'Wijha')->to($to)->subject($subject);
            $logo = $message->embed(public_path('assets/wijha-email-logo.png'));
            $html = str_replace('cid:wijha-logo', $logo, $html);
            foreach ($inlineImages as $key => $image) {
                if (! is_array($image) || ! isset($image['data'], $image['name'], $image['mime'])) {
                    continue;
                }
                $cid = $message->embedData((string) $image['data'], (string) $image['name'], (string) $image['mime']);
                $html = str_replace('cid:'.$key, $cid, $html);
            }
            $message->getSymfonyMessage()->html($html);
            foreach ($attachments as $attachment) {
                $message->attachData(
                    (string) $attachment['data'],
                    (string) $attachment['name'],
                    ['mime' => (string) $attachment['mime']],
                );
            }
        });
    }
}
