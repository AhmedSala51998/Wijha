<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Session\Session;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class PortalLayoutService
{
    public function __construct(
        private readonly Response $response,
        private readonly Session $session,
        private readonly AdminToolsService $adminToolsService,
        private readonly TravelBookingService $travelBookingService,
        private readonly SiteContextService $siteContextService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function checkCsrf(): void
    {
        if (hash_equals(
            $this->siteContextService->csrf(),
            (string) ($this->request->post('csrf') ?? '')
        )) {
            return;
        }
        $this->response->setStatusCode(419);
        $message = $this->bookingLifecycleService->text('travel.your_session_expired_refresh_the_page_and_try_again');
        if (str_contains($this->request->server('HTTP_ACCEPT') ?? '', 'application/json')
            || $this->request->routeIs('site.favorite_state')) {
            $this->response->headers->set('Content-Type', 'application/json; charset=UTF-8');
            $this->response->setContent(json_encode(['error' => $message]));
            throw new HttpResponseException($this->response);
        }
        $this->page(
            $this->bookingLifecycleService->text('travel.session_expired'),
            $this->views->make(
                'shared.portal-layout.check-csrf.shell',
                [
                    'bookingLifecycleService' => $this->bookingLifecycleService,
                    'message' => $message ?? null,
                    'input' => $this->request,
                ]
            )
        );
        throw new HttpResponseException($this->response);
    }

    public function page(string $title, View $content): Response
    {
        $pendingNotice = $this->siteContextService->takeFlash();
        $pendingNoticeType = $this->siteContextService->takeFlashType();
        $lang = $this->siteContextService->currentLanguage();
        $dir = $lang === 'en' ? 'ltr' : 'rtl';
        $base = $this->siteContextService->basePath();
        $isAdmin = $this->request->is('admin/*');
        $themeKey = $isAdmin ? 'wijha-admin-theme' : 'wijha-theme';
        $socials = [
            [
                'instagram',
                'Instagram',
                $this->siteContextService->cfg('SOCIAL_INSTAGRAM') ?: 'https://www.instagram.com/',
            ],
            [
                'x',
                'X',
                $this->siteContextService->cfg('SOCIAL_X') ?: 'https://x.com/',
            ],
            [
                'tiktok',
                'TikTok',
                $this->siteContextService->cfg('SOCIAL_TIKTOK') ?: 'https://www.tiktok.com/',
            ],
        ];
        $canOpen = fn (string $tab): bool => empty($this->session->get('portal.admin'))
            || $this->adminToolsService->adminCan($this->adminToolsService->adminTabPermission($tab));

        $page = $isAdmin ? 'admin.page' : 'site.page';
        $html = $this->views->make($page, [
            'title' => $title,
            'contentView' => $content->name(),
            'contentData' => $content->getData(),
            'pendingNotice' => $pendingNotice,
            'pendingNoticeType' => $pendingNoticeType,
            'lang' => $lang,
            'dir' => $dir,
            'isAdmin' => $isAdmin,
            'themeKey' => $themeKey,
            'socials' => $socials,
            'travelBookingService' => $this->travelBookingService,
            'canOpen' => $canOpen,
            'hotelAdmin' => $this->request->routeIs('admin.hotels'),
            'adminScripts' => [
                'admin-selects.js',
                'admin-date-picker.js',
                'admin-delete-confirm.js',
                'admin-sidebar.js',
            ],
            'hotelScripts' => ['leaflet/leaflet.js', 'hotels.js', 'admin-hotel-map.js'],
        ])->render();

        return $this->response->setContent(str_replace(
            ['href="/', 'action="/', 'src="/'],
            [
                'href="'.$base.'/',
                'action="'.$base.'/',
                'src="'.$base.'/',
            ],
            $html
        ));
    }
}
