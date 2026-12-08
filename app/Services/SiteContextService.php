<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Translation\Translator;

#[Scoped]
final class SiteContextService
{
    public function __construct(
        private readonly Session $session,
        private readonly Repository $config,
        private readonly Translator $translator,
        private readonly Request $request,
        private readonly PublicUrlSlugService $publicUrlSlugService,
    ) {}

    public function basePath(): string
    {
        return $this->request->getBasePath();
    }

    public function cfg(string $key): string
    {
        return (string) $this->config->get('wijha.'.$key, '');
    }

    public function csrf(): string
    {
        return $this->request->session()->token();
    }

    public function currentLanguage(): string
    {
        return $this->translator->getLocale();
    }

    public function flash(string $message, string $type = 'success'): void
    {
        $this->session->put('portal.flash', $message);
        $this->session->put('portal.flash_type', in_array($type, ['success', 'error'], true) ? $type : 'success');
    }

    public function h(mixed $v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function takeFlash(): string
    {
        return $this->session->pull('portal.flash', '');
    }

    public function takeFlashType(): string
    {
        return $this->session->pull('portal.flash_type', 'success');
    }

    public function url(string $path, array $query = []): string
    {
        $query = $this->publicUrlSlugService->urlQuery($path, $query);

        return $path.($query ? '?'.http_build_query($query) : '');
    }

    public function canonicalUrl(string $url): string
    {
        $parts = parse_url($url);
        if (! is_array($parts)) {
            return $url;
        }
        $path = (string) ($parts['path'] ?? '/');
        $rawQuery = (string) ($parts['query'] ?? '');
        // Older redirects occasionally appended "&edit=..." without a '?'.
        // Normalize those before rewriting numeric IDs to their slug keys.
        if ($rawQuery === '' && str_contains($path, '&')) {
            [$path, $rawQuery] = explode('&', $path, 2);
        }
        parse_str($rawQuery, $query);
        $query = $this->publicUrlSlugService->urlQuery($path, $query);
        $result = $path.($query ? '?'.http_build_query($query) : '');
        if (isset($parts['fragment'])) {
            $result .= '#'.$parts['fragment'];
        }

        return $result;
    }

    public function queryId(string $resource, string $legacyKey): int
    {
        $byKey = $this->request->attributes->get('public_url_query_ids', []);
        $byResource = $this->request->attributes->get('public_url_ids', []);
        $resolved = is_array($byKey) ? ($byKey[$legacyKey] ?? null) : null;
        $resolved ??= is_array($byResource) ? ($byResource[$resource] ?? null) : null;
        if ($resolved !== null) {
            return (int) $resolved;
        }
        $legacy = $this->request->query($legacyKey);

        return is_scalar($legacy) && ctype_digit((string) $legacy) ? (int) $legacy : 0;
    }

    public function validDate(string $s): bool
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $s);

        return $d && $d->format('Y-m-d') === $s;
    }
}
