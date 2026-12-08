<?php

namespace App\Services;

use App\Repositories\CustomerRepository;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class CustomerAuthenticationService
{
    public function __construct(
        private readonly Session $session,
        private readonly Hasher $hasher,
        private readonly CustomerRepository $customers,
        private readonly Factory $auth,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
        private readonly \Illuminate\Contracts\View\Factory $views,
    ) {}

    public function showAuthenticate(): void
    {
        if ($this->request->method() !== 'POST') {
            $this->travelBookingService->redirect('/');
        }
        $this->portalLayoutService->checkCsrf();
        $loginEmail = mb_strtolower(trim((string) ($this->request->post('email') ?? '')));
        if (! $this->travelBookingService->loginThrottle('user', $loginEmail)) {
            $this->siteContextService->flash('محاولات كثيرة. حاول بعد 15 دقيقة.');
            $this->travelBookingService->redirect('/login');
        }
        $guard = $this->auth->guard('customer');
        if (! $guard->attempt([
            'email' => $loginEmail,
            'password' => (string) ($this->request->post('password') ?? ''),
        ])) {
            $this->travelBookingService->loginThrottle('user', $loginEmail, true);
            $this->siteContextService->flash('البريد أو كلمة المرور غير صحيحة.');
            $this->travelBookingService->redirect('/login');
        }
        $this->travelBookingService->loginThrottle('user', $loginEmail, false, true);
        $found = $guard->user();
        $this->session->put('portal.user_id', (int) $found->getKey());
        $this->session->put('portal.auth_fingerprint', hash('sha256', $found['password_hash']));
        $next = $this->session->get('portal.after_login') ?? '/account';
        $this->session->forget('portal.after_login');
        $this->travelBookingService->redirect(
            str_starts_with($next, '/') && ! str_starts_with($next, '//') ? $next : '/account'
        );
    }

    public function showLogin(): Response
    {
        if ($this->travelBookingService->user()) {
            $this->travelBookingService->redirect('/account');
        }
        $msg = $this->siteContextService->takeFlash();
        $pageMarkup = $this->views->make(
            'site.customer-authentication.show-login.shell',
            [
                'msg' => $msg ?? null,
                'siteContextService' => $this->siteContextService,
            ]
        );

        return $this->portalLayoutService->page('دخول', $pageMarkup);
    }

    public function showLogout(): void
    {
        if ($this->request->method() !== 'POST') {
            $this->travelBookingService->redirect('/');
        }
        $this->portalLayoutService->checkCsrf();
        $this->auth->guard('customer')->logout();
        $this->session->forget('portal.user_id');
        $this->session->migrate(true);
        $this->travelBookingService->redirect('/');
    }

    public function showRegister(): Response
    {
        if ($this->travelBookingService->user()) {
            $this->travelBookingService->redirect('/account');
        }
        $msg = $this->siteContextService->takeFlash();
        $pageMarkup = $this->views->make(
            'site.customer-authentication.show-register.shell',
            [
                'msg' => $msg ?? null,
                'siteContextService' => $this->siteContextService,
            ]
        );

        return $this->portalLayoutService->page('إنشاء حساب', $pageMarkup);
    }

    public function showSignup(): void
    {
        if ($this->request->method() !== 'POST') {
            $this->travelBookingService->redirect('/');
        }
        $this->portalLayoutService->checkCsrf();
        $name = trim((string) ($this->request->post('name') ?? ''));
        $email = mb_strtolower(trim((string) ($this->request->post('email') ?? '')));
        $password = (string) ($this->request->post('password') ?? '');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 190
            || strlen($password) < 12
            || strlen($password) > 72
            || str_contains($password, "\x00")
            || ! hash_equals($password, (string) ($this->request->post('confirm') ?? ''))) {
            $this->siteContextService->flash('تحقق من الاسم والبريد وكلمة المرور وتأكيدها.');
            $this->travelBookingService->redirect('/register');
        }
        try {
            $customer = $this->customers->register(
                $name,
                $email,
                $this->hasher->make($password),
            );
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                $this->siteContextService->flash('البريد مستخدم بالفعل. سجل الدخول.');
                $this->travelBookingService->redirect('/register');
            }
            throw $e;
        }
        $this->auth->guard('customer')->login($customer);
        $this->session->put('portal.user_id', (int) $customer->getKey());
        $this->session->forget('portal.auth_fingerprint');
        $this->travelBookingService->user();
        $next = $this->session->get('portal.after_login') ?? '/account';
        $this->session->forget('portal.after_login');
        $this->travelBookingService->redirect(
            str_starts_with($next, '/') && ! str_starts_with($next, '//') ? $next : '/account'
        );
    }
}
