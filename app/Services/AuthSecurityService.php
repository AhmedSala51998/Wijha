<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

#[Scoped]
final class AuthSecurityService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
    ) {}

    public function authRateAllowed(
        string $scope,
        string $identity,
        bool $failed = false,
        bool $clear = false,
    ): bool {
        static $ready = false;
        $connection = $this->connection;
        if (! $ready) {

            $q = $connection->table('site_content')
                ->select('content_value')
                ->where('content_key', 'auth_guard_v1')
                ->get()
                ->map(static fn (object $row): array => (array) $row);
            if ((array_values($q->first(null, []))[0] ?? false) === false) {
                $connection->unprepared(file_get_contents(base_path('database/migrate_security.sql')));
                $connection->table('site_content')
                    ->insertOrIgnore([
                        'content_key' => 'auth_guard_v1',
                        'content_value' => '1',
                    ]);
            }
            $connection->table('auth_rate_limits')
                ->whereRaw('window_start<? LIMIT 1000', [time() -
                                                86400])
                ->delete();
            $ready = true;
        }
        // Trust only the server-observed peer. Forwarded headers cannot reset this guard.
        $peer = (string) ($this->request->server('REMOTE_ADDR') ?? 'cli');
        $secret = $this->siteContextService->cfg('APP_KEY') ?: 'wijha-auth-rate';
        $keys = [
            hash_hmac('sha256', $scope.'|peer|'.$peer, $secret) => 50,
            hash_hmac(
                'sha256',
                $scope.'|identity|'.$peer.'|'.mb_strtolower(trim($identity)),
                $secret
            ) => 5,
        ];
        $identityKey = array_key_last($keys);
        ksort($keys);
        $connection->beginTransaction();
        try {
            $allowed = true;
            foreach ($keys as $key => $limit) {
                $connection->table('auth_rate_limits')
                    ->insertOrIgnore([
                        'bucket_key' => $key,
                        'attempts' => 0,
                        'window_start' => time(),
                    ]);

                $q = $connection->table('auth_rate_limits')
                    ->select('attempts', 'window_start')
                    ->where('bucket_key', $key)
                    ->lockForUpdate()
                    ->get()
                    ->map(static fn (object $row): array => (array) $row);
                $row = $q->first(null, false);
                $expired = time() - (int) $row['window_start'] >= 900;
                $count = $expired ? 0 : (int) $row['attempts'];
                $since = $expired ? time() : (int) $row['window_start'];
                if ($clear && $key === $identityKey) {
                    $count = 0;
                }
                if ($failed) {
                    $count++;
                }
                $connection->table('auth_rate_limits')
                    ->where('bucket_key', $key)
                    ->update([
                        'attempts' => $count,
                        'window_start' => $since,
                    ]);
                if ($count >= $limit) {
                    $allowed = false;
                }
            }
            $connection->commit();

            return $allowed;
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
}
