<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Scoped]
final class HotelLocationResolveService
{
    public function __construct(
        private readonly Response $response,
        private readonly Request $request,
    ) {}

    public function hotelMapsHostAllowed(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || isset($parts['user'])
            || isset($parts['port']) && (int) $parts['port'] !== 443) {
            return false;
        }
        $host = strtolower(rtrim((string) ($parts['host'] ?? ''), '.'));
        if (in_array($host, ['goo.gl', 'maps.app.goo.gl'], true)) {
            return true;
        }

        return preg_match(
            '/^(?:[a-z0-9-]+\.)*google\.(?:com|[a-z]{2,3}|co\.[a-z]{2})$/',
            $host
        ) === 1;
    }

    public function hotelMapsReply(int $status, array $payload): never
    {
        $this->response->setStatusCode($status);
        $this->response->setContent(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
        throw new HttpResponseException($this->response);
    }

    public function resolve(): Response
    {
        $this->response->headers->set('Content-Type', 'application/json; charset=utf-8');
        $this->response->headers->set('Cache-Control', 'no-store');
        if (! function_exists('curl_init')) {
            $this->hotelMapsReply(503, ['error' => 'resolver_unavailable']);
        }
        $target = trim((string) ($this->request->query('url') ?? ''));
        if ($target === '' || strlen($target) > 2048
            || ! $this->hotelMapsHostAllowed($target)) {
            $this->hotelMapsReply(400, ['error' => 'invalid_google_maps_url']);
        }
        for ($hop = 0; $hop < 8; $hop++) {
            if (! $this->hotelMapsHostAllowed($target)) {
                $this->hotelMapsReply(400, ['error' => 'redirect_outside_google_maps']);
            }
            $curl = curl_init($target);
            $responseHeaders = '';
            curl_setopt_array(
                $curl,
                [
                    CURLOPT_NOBODY => false,
                    CURLOPT_HTTPGET => true,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_TIMEOUT => 12,
                    CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                    CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
                    CURLOPT_USERAGENT => 'WijhaHotelMap/1.0',
                    CURLOPT_HEADERFUNCTION => function ($handle, string $line) use (&$responseHeaders): int {
                        $responseHeaders .= $line;

                        return strlen($line);
                    },
                    CURLOPT_WRITEFUNCTION => fn ($handle, string $chunk): int => strlen($chunk),
                ]
            );
            $requestOk = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            $error = curl_error($curl);
            curl_close($curl);
            if ($requestOk === false) {
                $this->hotelMapsReply(
                    502,
                    [
                        'error' => $error !== '' ? 'google_maps_unavailable' : 'link_resolution_failed',
                    ]
                );
            }
            if (in_array($status, [301, 302, 303, 307, 308], true)) {
                preg_match_all('/^Location:\s*(.+)$/im', $responseHeaders, $matches);
                $location = trim((string) (end($matches[1]) ?: ''));
                if ($location === '') {
                    $this->hotelMapsReply(502, ['error' => 'link_resolution_failed']);
                }
                if (str_starts_with($location, '//')) {
                    $location = 'https:'.$location;
                } elseif (str_starts_with($location, '/')) {
                    $parts = parse_url($target);
                    $location = 'https://'.($parts['host'] ?? '').$location;
                } elseif (! str_starts_with(strtolower($location), 'https://')) {
                    $parts = parse_url($target);
                    $path = (string) ($parts['path'] ?? '/');
                    $directory = substr($path, 0, (int) strrpos($path, '/') + 1);
                    $location = 'https://'.($parts['host'] ?? '').$directory.$location;
                }
                $target = $location;

                continue;
            }
            if ($status >= 200 && $status < 300) {
                $this->hotelMapsReply(200, ['url' => $target]);
            }
            $this->hotelMapsReply(502, ['error' => 'link_resolution_failed']);
        }
        $this->hotelMapsReply(502, ['error' => 'too_many_redirects']);

        return $this->response;
    }
}
