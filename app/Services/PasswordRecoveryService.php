<?php

namespace App\Services;

use App\Enums\PasswordRecoveryStep;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Contracts\Session\Session;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

final class PasswordRecoveryService
{
    public function __construct(
        private readonly Session $session,
        private readonly ConnectionInterface $connection,
        private readonly Hasher $hasher,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly MailerService $mailerService,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function forgot(): void
    {
        $this->process(PasswordRecoveryStep::Forgot);
    }

    public function sendReset(): void
    {
        $this->process(PasswordRecoveryStep::SendReset);
    }

    public function resendReset(): void
    {
        $this->process(PasswordRecoveryStep::ResendReset);
    }

    public function resetCode(): void
    {
        $this->process(PasswordRecoveryStep::ResetCode);
    }

    public function verifyReset(): void
    {
        $this->process(PasswordRecoveryStep::VerifyReset);
    }

    public function newPassword(): void
    {
        $this->process(PasswordRecoveryStep::NewPassword);
    }

    public function saveReset(): void
    {
        $this->process(PasswordRecoveryStep::SaveReset);
    }

    private function process(PasswordRecoveryStep $step): void
    {
        $en = $this->siteContextService->currentLanguage() === 'en';
        $tr = fn (string $ar, string $english): string => $en ? $english : $ar;
        $render = function (
            string $step,
            string $title,
            string $description,
            View $form,
            string $error = '',
        ) use ($tr): void {
            $pageData = [];
            $pageData['shell'] = [
                'tr' => $tr ?? null,
                'title' => $title ?? null,
                'description' => $description ?? null,
                'step' => $step ?? null,
                'error' => $error ?? null,
                'form' => $form ?? null,
            ];
            $this->portalLayoutService->page($title, $this->views->make(
                'site.password-recovery.handle.page-markup',
                ['sections' => $pageData ?? []],
            ));
        };
        $tokenValid = function (): ?array {
            $uid = (int) ($this->session->get('portal.reset_user_id') ?? 0);
            $proof = (string) ($this->session->get('portal.reset_proof') ?? '');
            if (! $uid || ! preg_match('/^[a-f0-9]{64}$/', $proof)) {
                return null;
            }

            $q = $this->connection->table('password_resets as r')
                ->select('r.user_id')
                ->where('r.user_id', $uid)
                ->where('r.verified_hash', hash('sha256', $proof))
                ->whereRaw('r.expires_at>NOW()')
                ->get()
                ->map(static fn (object $row): array => (array) $row);

            return $q->first(null, false) ?: null;
        };
        if (in_array(
            $step,
            [PasswordRecoveryStep::SendReset, PasswordRecoveryStep::ResendReset,
                PasswordRecoveryStep::VerifyReset, PasswordRecoveryStep::SaveReset],
            true
        )) {
            if ($this->request->method() !== 'POST') {
                $this->travelBookingService->redirect('/forgot');
            }
            $this->portalLayoutService->checkCsrf();
            if ($step === PasswordRecoveryStep::SendReset || $step === PasswordRecoveryStep::ResendReset) {
                $resending = $step === PasswordRecoveryStep::ResendReset;
                $email = $resending ? (string) ($this->session->get('portal.reset_target_email') ?? '') :
                    mb_strtolower(trim((string) ($this->request->post('email') ?? '')));
                if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
                    $this->siteContextService->flash(
                        $tr('أدخل بريدًا إلكترونيًا صحيحًا.', 'Enter a valid email address.')
                    );
                    $this->travelBookingService->redirect('/forgot');
                }
                $back = $resending ? '/reset-code' : '/forgot';
                $now = time();
                if ($now - (int) ($this->session->get('portal.reset_last_request') ?? 0) < 60) {
                    $this->siteContextService->flash(
                        $tr(
                            'انتظر حتى ينتهي العداد قبل إعادة الإرسال.',
                            'Wait until the countdown ends before resending.'
                        )
                    );
                    $this->travelBookingService->redirect(
                        ! empty($this->session->get('portal.reset_target_email')) ? '/reset-code' : $back
                    );
                }
                if (! $this->travelBookingService->loginThrottle('reset', $email, true)) {
                    $this->siteContextService->flash(
                        $tr(
                            'محاولات كثيرة. حاول بعد 15 دقيقة.',
                            'Too many attempts. Try again in 15 minutes.'
                        )
                    );
                    $this->travelBookingService->redirect($back);
                }
                if (! $resending) {
                    $this->session->forget('portal.reset_user_id');
                    $this->session->forget('portal.reset_proof');
                    $this->session->put('portal.reset_target_email', $email);
                }

                $q = $this->connection->table('users')
                    ->select('id', 'email')
                    ->where('email', $email)
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $user = $q->first(null, false);
                if ($user) {

                    $q = $this->connection->table('password_resets')
                        ->selectRaw('GREATEST(0,TIMESTAMPDIFF(SECOND,NOW(),resend_at))')
                        ->where('user_id', $user['id'])
                        ->get()
                        ->map(static fn (object $row): array => (array) $row);
                    $remaining = (int) (array_values($q->first(null, []))[0] ?? false);
                    if ($remaining > 0) {
                        $this->session->put('portal.reset_last_request', $now - (60 - $remaining));
                        $this->siteContextService->flash(
                            $tr(
                                'انتظر حتى ينتهي العداد قبل إعادة الإرسال.',
                                'Wait until the countdown ends before resending.'
                            )
                        );
                        $this->travelBookingService->redirect($back);
                    }
                    $code = (string) random_int(100000, 999999);
                    $secret = $this->siteContextService->cfg('APP_KEY');
                    if (! preg_match('/^[a-f0-9]{64}$/i', $secret)) {
                        error_log('Password reset requires APP_KEY');
                        $this->siteContextService->flash(
                            $tr(
                                'خدمة الاستعادة غير مهيأة. راجع إعدادات الموقع.',
                                'Password recovery is not configured. Check site settings.'
                            )
                        );
                        $this->travelBookingService->redirect($back);
                    }
                    $hash = hash_hmac('sha256', $code, $secret);
                    try {
                        $this->mailerService->sendResetEmail($email, $code);
                    } catch (\Throwable $error) {
                        if ($error instanceof HttpResponseException) {
                            throw $error;
                        }
                        error_log('Password reset email failed: '.$error->getMessage());
                        $this->siteContextService->flash(
                            $tr(
                                'تعذر إرسال البريد الآن. راجع إعدادات SMTP وحاول لاحقًا.',
                                'Could not send email. Check SMTP settings and try later.'
                            )
                        );
                        $this->travelBookingService->redirect($back);
                    }

                    $q = $this->connection->table('password_resets')
                        ->upsert([
                            'user_id' => $user['id'],
                            'code_hash' => $hash,
                            'attempts' => 0,
                            'expires_at' => $this->connection->raw('DATE_ADD(NOW(),INTERVAL 10 MINUTE)'),
                            'resend_at' => $this->connection->raw('DATE_ADD(NOW(),INTERVAL 60 SECOND)'),
                            'verified_hash' => null,
                        ], ['user_id'], [
                            'code_hash',
                            'attempts' => 0,
                            'expires_at',
                            'resend_at',
                            'verified_hash' => null,
                        ]);
                    $this->session->put('portal.reset_user_id', (int) $user['id']);
                    $this->session->forget('portal.reset_proof');
                }
                $this->session->put('portal.reset_last_request', time());
                $this->siteContextService->flash(
                    $resending ? $tr(
                        'أرسلنا رمزًا جديدًا إلى بريدك. الرمز السابق لم يعد صالحًا.',
                        ('A new code was sent to your email. The previous code is no '
                            .'longer valid.')
                    ) : $tr(
                        ('إذا كان البريد مسجلًا فستصلك رسالة بالرمز. افحص صندوق الوارد '
                            .'والرسائل غير المرغوبة.'),
                        ('If this email is registered, a code will arrive. Check your '
                            .'inbox and spam folder.')
                    )
                );
                $this->travelBookingService->redirect('/reset-code');
            }
            if ($step === PasswordRecoveryStep::VerifyReset) {
                $uid = (int) ($this->session->get('portal.reset_user_id') ?? 0);
                $code = (string) ($this->request->post('code') ?? '');
                if (! $uid || ! preg_match('/^[0-9]{6}$/', $code)) {
                    $this->siteContextService->flash($tr('أدخل الرمز المكوّن من ٦ أرقام.',
                        'Enter the six-digit code.'));
                    $this->travelBookingService->redirect('/reset-code');
                }

                $q = $this->connection->table('password_resets')
                    ->select('code_hash', 'attempts', 'expires_at')
                    ->where('user_id', $uid)
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $row = $q->first(null, false);
                if (! $row || strtotime((string) $row['expires_at']) <= time()
                    || (int) $row['attempts'] >= 5) {
                    $this->siteContextService->flash(
                        $tr(
                            'انتهت صلاحية الرمز أو المحاولات. أعد الإرسال من هنا.',
                            'Code expired or attempts exhausted. Resend from this page.'
                        )
                    );
                    $this->travelBookingService->redirect('/reset-code');
                }

                $q = $this->connection->table('password_resets')
                    ->where('user_id', $uid)
                    ->where('attempts', '<', 5)
                    ->whereRaw('expires_at>NOW()')
                    ->whereRaw('verified_hash IS NULL')
                    ->update([
                        'attempts' => $this->connection->raw('attempts+1'),
                    ]);
                if (! $q) {
                    $this->siteContextService->flash(
                        $tr(
                            'انتهت صلاحية الرمز. أعد الإرسال من هنا.',
                            'Code expired. Resend from this page.'
                        )
                    );
                    $this->travelBookingService->redirect('/reset-code');
                }
                if (! hash_equals(
                    $row['code_hash'],
                    hash_hmac('sha256', $code, $this->siteContextService->cfg('APP_KEY'))
                )) {
                    $this->siteContextService->flash($tr('الرمز غير صحيح. حاول مجددًا.',
                        'Incorrect code. Try again.'));
                    $this->travelBookingService->redirect('/reset-code');
                }
                $proof = bin2hex(random_bytes(32));

                $q = $this->connection->table('password_resets')
                    ->where('user_id', $uid)
                    ->whereRaw('expires_at>NOW()')
                    ->update([
                        'verified_hash' => hash('sha256', $proof),
                    ]);
                $this->session->put('portal.reset_proof', $proof);
                $this->travelBookingService->redirect('/new-password');
            }
            if (! $tokenValid()) {
                $this->siteContextService->flash($tr('تحقق من الرمز مرة أخرى.', 'Verify your code again.'));
                $this->travelBookingService->redirect('/forgot');
            }
            $password = (string) ($this->request->post('password') ?? '');
            $confirm = (string) ($this->request->post('confirm') ?? '');
            if (mb_strlen($password) < 12 || strlen($password) > 72
                || str_contains($password, "\x00")
                || ! preg_match('/\p{L}/u', $password)
                || ! preg_match('/[0-9]/', $password)
                || ! hash_equals($password, $confirm)) {
                $this->siteContextService->flash(
                    $tr(
                        ('كلمة المرور يجب أن تضم ١٢ حرفًا على الأقل وحرفًا ورقمًا، مع '
                            .'تطابق التأكيد.'),
                        ('Use at least 12 characters including a letter and a number, '
                            .'and confirm the ')
                            .'same password.'
                    )
                );
                $this->travelBookingService->redirect('/new-password');
            }
            $connection = $this->connection;
            $connection->beginTransaction();
            try {

                $q = $connection->table('password_resets')
                    ->where('user_id', (int) $this->session->get('portal.reset_user_id'))
                    ->where('verified_hash', hash('sha256', $this->session->get('portal.reset_proof')))
                    ->whereRaw('expires_at>NOW()')
                    ->delete();
                if (! $q) {
                    throw new \RuntimeException('Reset expired');
                }

                $q = $connection->table('users')
                    ->where('id', (int) $this->session->get('portal.reset_user_id'))
                    ->update([
                        'password_hash' => $this->hasher->make($password),
                    ]);
                $connection->commit();
            } catch (\Throwable $error) {
                if ($error instanceof HttpResponseException) {
                    throw $error;
                }
                $connection->rollBack();
                error_log('Reset update failed: '.$error->getMessage());
                $this->siteContextService->flash(
                    $tr(
                        'تعذر تحديث كلمة المرور. حاول طلب رمز جديد.',
                        'Could not update your password. Request a new code.'
                    )
                );
                $this->travelBookingService->redirect('/forgot');
            }
            $this->session->forget('portal.reset_user_id');
            $this->session->forget('portal.reset_proof');
            $this->session->forget('portal.reset_target_email');
            $this->session->forget('portal.reset_last_request');
            $this->session->migrate(true);
            $this->siteContextService->flash(
                $tr(
                    'تم تغيير كلمة المرور. سجّل دخولك الآن.',
                    'Password updated. Sign in now.'
                )
            );
            $this->travelBookingService->redirect('/login');
        }
        $error = $this->siteContextService->takeFlash();
        $hidden = $this->views->make(
            'site.password-recovery.handle.input',
            ['siteContextService' => $this->siteContextService]
        );
        if ($step === PasswordRecoveryStep::Forgot) {
            $form = $this->views->make(
                'site.password-recovery.handle.btn',
                [
                    'siteContextService' => $this->siteContextService,
                    'hidden' => $hidden ?? null,
                    'tr' => $tr ?? null,
                ]
            );
            $render(
                'email',
                $tr('نسيت كلمة المرور؟', 'Forgot your password?'),
                $tr(
                    'أدخل البريد المرتبط بحسابك وسنرسل لك رمزًا صالحًا لمدة ١٠ دقائق.',
                    'Enter your account email to receive a code valid for 10 minutes.'
                ),
                $form,
                $error
            );
        } elseif ($step === PasswordRecoveryStep::ResetCode) {
            if (empty($this->session->get('portal.reset_target_email'))) {
                $this->travelBookingService->redirect('/forgot');
            }
            $readyAt = (int) ($this->session->get('portal.reset_last_request') ?? 0) + 60;
            $form = $this->views->make(
                'site.password-recovery.handle.reset-code-form',
                [
                    'siteContextService' => $this->siteContextService,
                    'hidden' => $hidden ?? null,
                    'tr' => $tr ?? null,
                    'readyAt' => $readyAt ?? null,
                ]
            );
            $render(
                'code',
                $tr('أدخل رمز التحقق', 'Enter your code'),
                $tr(
                    'اكتب الرمز المكوّن من ٦ أرقام الذي وصلك عبر البريد.',
                    'Enter the six-digit code sent to your email.'
                ),
                $form,
                $error
            );
        } elseif ($step === PasswordRecoveryStep::NewPassword) {
            if (! $tokenValid()) {
                $this->siteContextService->flash($tr('تحقق من الرمز أولًا.', 'Verify your code first.'));
                $this->travelBookingService->redirect('/forgot');
            }
            $form = $this->views->make(
                'site.password-recovery.handle.reset-hint',
                [
                    'siteContextService' => $this->siteContextService,
                    'hidden' => $hidden ?? null,
                    'tr' => $tr ?? null,
                ]
            );
            $render(
                'password',
                $tr('كلمة مرور جديدة', 'Set a new password'),
                $tr(
                    'أنشئ كلمة مرور قوية ولا تشاركها مع أحد.',
                    'Choose a strong password and keep it private.'
                ),
                $form,
                $error
            );
        }
    }
}
