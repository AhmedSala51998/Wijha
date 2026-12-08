<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;

#[Scoped]
final class OperationalHealthService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly AdminToolsService $adminToolsService,
        private readonly TravelBookingService $travelBookingService,
        private readonly SiteContextService $siteContextService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Factory $views,
    ) {}

    public function adminOperationalHealth(): array
    {
        $panels = [];
        $this->adminToolsService->adminRequire('bookings');

        $q = $this->connection->table('site_content')
            ->select('content_value')
            ->where('content_key', 'travel_worker_last_run')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $last = (array_values($q->first(null, []))[0] ?? false);
        $smtp = $this->siteContextService->cfg('SMTP_HOST') !== ''
            && $this->siteContextService->cfg('SMTP_USER') !== ''
            && $this->siteContextService->cfg('SMTP_PASSWORD') !== ''
            && filter_var($this->siteContextService->cfg('SMTP_FROM'), FILTER_VALIDATE_EMAIL);
        $counts = $this->connection->table('notification_outbox')
            ->selectRaw(('SUM(status=\'sent\') AS sent,SUM(status=\'queued\' AND '
                            .'attempts<5) AS ')
            .'waiting,SUM(status=\'queued\' AND attempts>=5) AS exhausted')
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->first(null, false);
        $panels[] = $this->views->make(
            'admin.operational-health.admin-operational-health.box',
            [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'adminToolsService' => $this->adminToolsService,
                'travelBookingService' => $this->travelBookingService,
                'smtp' => $smtp ?? null,
                'last' => $last ?? null,
                'counts' => $counts ?? null,
            ]
        );

        return $panels;
    }
}
