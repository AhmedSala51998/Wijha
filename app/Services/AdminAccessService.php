<?php

namespace App\Services;

use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Session\Session;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class AdminAccessService
{
    public function __construct(
        private readonly Response $response,
        private readonly Session $session,
        private readonly AuthFactory $auth,
        private readonly AdminToolsService $adminToolsService,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly SiteContextService $siteContextService,
        private readonly SiteSettingsService $siteSettingsService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function ready(): void
    {
        if (! $this->siteSettingsService->adminSchemaReady()) {
            $this->response->setStatusCode(503);
            throw new HttpResponseException($this->response->setContent(('استورد database/migrate_admin.sql في قاعدة بيانات وجهة '
                    .'الحالية أولًا. لا ')
                    .'تحذف قاعدة البيانات.'));
        }
        $hash = $this->siteContextService->cfg('ADMIN_PASSWORD_HASH');
        if (! $hash || str_starts_with($hash, 'replace_')) {
            $this->response->setStatusCode(503);
            throw new HttpResponseException($this->response->setContent('اضبط ADMIN_PASSWORD_HASH أولاً في ملف .env'));
        }
    }

    public function authorizeWrite(): void
    {
        $this->portalLayoutService->checkCsrf();
        if ((($this->request->post('logout') ?? null) !== null)) {
            $this->auth->guard('admin')->logout();
            $this->session->forget('portal.admin');
            $this->session->forget('portal.admin_staff_id');
            $this->session->migrate(true);
            $this->travelBookingService->redirect('/admin/dashboard');
        }
        if (empty($this->session->get('portal.admin'))) {
            if (! $this->travelBookingService->loginThrottle('admin', 'admin')) {
                $this->siteContextService->flash('محاولات كثيرة. حاول بعد 15 دقيقة.');
                $this->travelBookingService->redirect('/admin/dashboard');
            }
            $guard = $this->auth->guard('admin');
            if ($guard->attempt([
                'email' => (string) ($this->request->post('email') ?? ''),
                'password' => (string) ($this->request->post('password') ?? ''),
            ])) {
                $this->travelBookingService->loginThrottle('admin', 'admin', false, true);
                $this->session->put('portal.admin_staff_id', $guard->id() ?: null);
                $this->session->put('portal.admin', true);
                $this->travelBookingService->redirect('/admin/dashboard');
            }
            $this->travelBookingService->loginThrottle('admin', 'admin', true);
            $this->siteContextService->flash('كلمة المرور غير صحيحة');
            $this->travelBookingService->redirect('/admin/dashboard');
        }
    }

    public function loginPage(): void
    {
        if (empty($this->session->get('portal.admin'))) {
            $error = $this->siteContextService->takeFlash();
            $pageData = [];
            $pageData['admin-login-page'] = [
                'error' => $error ?? null,
                'siteContextService' => $this->siteContextService,
                'adminToolsService' => $this->adminToolsService,
            ];
            $this->portalLayoutService->page('دخول الإدارة', $this->views->make(
                'admin.access.login-page.page-markup',
                ['sections' => $pageData ?? []],
            ));
            throw new HttpResponseException($this->response);
        }
    }
}
