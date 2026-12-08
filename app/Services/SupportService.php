<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class SupportService
{
    public function __construct(
        private readonly Response $response,
        private readonly ConnectionInterface $connection,
        private readonly AccountUiService $accountUiService,
        private readonly AdminToolsService $adminToolsService,
        private readonly TravelBookingService $travelBookingService,
        private readonly PortalLayoutService $portalLayoutService,
        private readonly SiteContextService $siteContextService,
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function adminSupportRender(): array
    {
        $panels = [];
        $this->supportReady();
        $panels[] = $this->views->make(
            'admin.support.admin-support-render.h2',
            ['bookingLifecycleService' => $this->bookingLifecycleService]
        );
        $q = $this->connection->table('support_tickets as t')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->leftJoin('bookings as b', 'b.id', '=', 't.booking_id')
            ->selectRaw('t.*,u.email,b.reference_code')
            ->orderByRaw('t.updated_at DESC,t.id DESC')
            ->limit(100)
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $responseData = [];
        foreach ($q->all() as $t) {
            $tViewIndex1 = ($tViewIndex1 ?? -1) + 1;
            $responseData['t-rows1'][$tViewIndex1]['box'] = [
                't' => $t ?? null,
                'supportLabel' => $this->supportLabel(...),
                'supportThread' => $this->supportThread(...),
                'bookingLifecycleService' => $this->bookingLifecycleService,
            ];
            foreach (['open', 'answered', 'closed'] as $state) {
                $responseData['t-rows1'][$tViewIndex1]['state-rows2'][] = [
                    'state' => $state ?? null,
                    't' => $t ?? null,
                    'supportLabel' => $this->supportLabel(...),
                ];
            }
            $responseData['t-rows1'][$tViewIndex1]['btn'] = ['bookingLifecycleService' => $this
                ->bookingLifecycleService];
        }
        $panels[] = $this->views->make(
            'admin.support.admin-support-render.panel-2',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }

    public function adminSupportSave(): void
    {
        $this->adminToolsService->adminRequire('bookings');
        $this->supportReady();
        $id = (int) ($this->request->post('id') ?? 0);
        $status = (string) ($this->request->post('status') ?? '');
        $body = $this->request->post('body') ?? '';
        if (! in_array($status, ['open', 'answered', 'closed'], true)) {
            throw new \DomainException('حالة تذكرة غير صحيحة.');
        }
        if ($body !== '') {
            $body = $this->supportBody($body);
        }
        $connection = $this->connection;
        $connection->beginTransaction();
        try {

            $q = $connection->table('support_tickets')
                ->select('id')
                ->where('id', $id)
                ->lockForUpdate()
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if (! (array_values($q->first(null, []))[0] ?? false)) {
                throw new \DomainException('التذكرة غير موجودة.');
            }
            if ($body !== '') {
                $connection->table('support_messages')
                    ->insert([
                        'ticket_id' => $id,
                        'sender' => 'staff',
                        'body' => $body,
                    ]);
            }
            $connection->table('support_tickets')
                ->where('id', $id)
                ->update([
                    'status' => $status,
                    'updated_at' => $connection->raw('NOW()'),
                ]);
            $connection->commit();
        } catch (\Throwable $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }
            if ($connection->transactionLevel()) {
                $connection->rollBack();
            }
            throw $e;
        }
    }

    public function supportBody(mixed $body): string
    {
        if (! is_string($body) || mb_strlen(trim($body)) < 3
            || mb_strlen($body) > 4000) {
            throw new \DomainException(
                $this->bookingLifecycleService->text('travel.write_a_message_between_3_and_4_000_characters')
            );
        }

        return trim($body);
    }

    public function support(): Response
    {
        $u = $this->travelBookingService->requireUser();
        $this->supportReady();
        $id = (int) ($this->request->post('ticket') ?? 0)
            ?: $this->siteContextService->queryId('support_tickets', 'ticket');
        if ($this->request->method() === 'POST') {
            $this->portalLayoutService->checkCsrf();
            $body = $this->supportBody($this->request->post('body') ?? '');
            $connection = $this->connection;
            $connection->beginTransaction();
            try {
                if ($id) {

                    $q = $connection->table('support_tickets')
                        ->where('id', $id)
                        ->where('user_id', $u['id'])
                        ->lockForUpdate()
                        ->get()
                        ->map(static fn (object $row): array => (array) $row);
                    $ticket = $q->first(null, false);
                    if (! $ticket || $ticket['status'] === 'closed') {
                        throw new \DomainException(
                            $this->bookingLifecycleService->text('travel.this_ticket_cannot_receive_replies')
                        );
                    }
                    $connection->table('support_tickets')
                        ->where('id', $id)
                        ->update([
                            'status' => 'open',
                            'updated_at' => $connection->raw('NOW()'),
                        ]);
                } else {
                    $subject = $this->request->post('subject') ?? '';
                    if (! is_string($subject) || mb_strlen(trim($subject)) < 3
                        || mb_strlen($subject) > 160) {
                        throw new \DomainException(
                            $this->bookingLifecycleService->text('travel.check_the_ticket_subject')
                        );
                    }
                    $bookingId = (int) ($this->request->post('booking_id') ?? 0);
                    if ($bookingId && ! $this->travelBookingService->ownedBooking($bookingId)) {
                        throw new \DomainException(
                            $this->bookingLifecycleService->text('travel.the_booking_is_unavailable')
                        );
                    }
                    $id = (int) $connection->table('support_tickets')
                        ->insertGetId([
                            'user_id' => $u['id'],
                            'booking_id' => $bookingId ?: null,
                            'subject' => trim($subject),
                        ]);
                }
                $connection->table('support_messages')
                    ->insert([
                        'ticket_id' => $id,
                        'sender' => 'user',
                        'body' => $body,
                    ]);
                $connection->commit();
            } catch (\Throwable $e) {
                if ($e instanceof HttpResponseException) {
                    throw $e;
                }
                if ($connection->transactionLevel()) {
                    $connection->rollBack();
                }
                throw $e;
            }
            $this->siteContextService->flash(
                $this->bookingLifecycleService->text('travel.your_message_was_submitted_to_support')
            );
            $this->travelBookingService->redirect(
                $this->siteContextService->url('/support', [ 'ticket' => $id])
            );
        }
        $title = $this->bookingLifecycleService->text('travel.support_and_enquiries');
        $viewData = [];
        $viewData['account-shell-open'] = ['value' => $this->accountUiService->accountShellOpen($title,
            'support')];
        if ($id) {

            $q = $this->connection->table('support_tickets as t')
                ->leftJoin('bookings as b', 'b.id', '=', 't.booking_id')
                ->selectRaw('t.*,b.reference_code')
                ->where('t.id', $id)
                ->where('t.user_id', $u['id'])
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $t = $q->first(null, false);
            if (! $t) {
                $this->response->setStatusCode(404);
                throw new \DomainException($this->bookingLifecycleService->text('travel.ticket_not_found'));
            }
            $viewData['box'] = [
                't' => $t ?? null,
                'id' => $id ?? null,
                'supportLabel' => $this->supportLabel(...),
                'supportThread' => $this->supportThread(...),
            ];
            if ($t['status'] !== 'closed') {
                $viewData['btn'] = [
                    'siteContextService' => $this->siteContextService,
                    'id' => $id ?? null,
                    'bookingLifecycleService' => $this->bookingLifecycleService,
                ];
            }
            $viewData['text-link'] = ['bookingLifecycleService' => $this->bookingLifecycleService];
        } else {

            $q = $this->connection->table('bookings')
                ->select('id', 'reference_code')
                ->where('user_id', $u['id'])
                ->orderByRaw('id DESC')
                ->limit(100)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            $viewData['box-2'] = [
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'siteContextService' => $this->siteContextService,
            ];
            foreach ($q->all() as $b) {
                $viewData['b-rows1'][] = [
                    'b' => $b ?? null,
                    'input' => $this->request,
                    'siteContextService' => $this->siteContextService,
                ];
            }
            $viewData['btn-2'] = ['bookingLifecycleService' => $this->bookingLifecycleService];

            $q = $this->connection->table('support_tickets')
                ->where('user_id', $u['id'])
                ->orderByRaw('updated_at DESC,id DESC')
                ->limit(100)
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            foreach ($q->all() as $t) {
                $viewData['t-rows2'][] = [
                    'siteContextService' => $this->siteContextService,
                    't' => $t ?? null,
                    'supportLabel' => $this->supportLabel(...),
                ];
            }
            $viewData['content'] = true;
        }

        return $this->portalLayoutService->page($title, $this->views->make(
            'site.support.support-dispatch.html',
            [
                'sections' => $viewData ?? [],
            ]
        ));
    }

    public function supportLabel(string $status): string
    {
        return match ($status) {
            'open' => $this->bookingLifecycleService->text('travel.open'),
            'answered' => $this->bookingLifecycleService->text('travel.answered'),
            'closed' => $this->bookingLifecycleService->text('travel.closed'),
            default => $this->bookingLifecycleService->text('travel.in_progress'),
        };
    }

    public function supportReady(): void
    {
        static $ready = false;
        if ($ready) {
            return;
        }

        $q = $this->connection->table('site_content')
            ->select('content_value')
            ->where('content_key', 'support_v1')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        if ((array_values($q->first(null, []))[0] ?? false) === false) {
            foreach (explode(';', file_get_contents(base_path('database/migrate_support.sql'))) as $sql) {
                if (trim($sql) !== '') {
                    $this->connection->unprepared($sql);
                }
            }
            $this->connection->table('site_content')
                ->insertOrIgnore([
                    'content_key' => 'support_v1',
                    'content_value' => '1',
                ]);
        }
        $ready = true;
    }

    public function supportThread(int $id): string
    {

        $q = $this->connection->table('support_messages')
            ->select('sender', 'body', 'created_at')
            ->where('ticket_id', $id)
            ->orderByRaw('id')
            ->get()
            ->map(static fn (object $row): array => (array) $row);
        $viewData = [];
        $viewData['support-thread'] = true;
        foreach ($q->all() as $message) {
            $viewData['message-rows1'][] = [
                'message' => $message ?? null,
                'bookingLifecycleService' => $this->bookingLifecycleService,
                'siteContextService' => $this->siteContextService,
            ];
        }

        return $this->views->make('shared.support.support-thread.content', ['bodySections' => $viewData ?? []])
            ->render();
    }
}
