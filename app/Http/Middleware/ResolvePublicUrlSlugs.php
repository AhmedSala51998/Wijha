<?php

namespace App\Http\Middleware;

use App\Services\PublicUrlSlugService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ResolvePublicUrlSlugs
{
    public function __construct(private readonly PublicUrlSlugService $slugs) {}

    public function handle(Request $request, Closure $next): Response
    {
        $mappings = $this->slugs->mappings($request->getPathInfo());
        if (! $mappings) {
            return $next($request);
        }

        $query = $request->query->all();
        $canonical = false;
        $resolved = [];
        $resolvedQuery = [];
        foreach ($mappings as $legacyKey => $mapping) {
            $slugKey = $mapping['slug'];
            if (array_key_exists($slugKey, $query)) {
                $slug = (string) $query[$slugKey];
                $id = $this->slugs->resolve($mapping['resource'], $slug);
                if (! $id) {
                    abort(404);
                }
                $resolved[$mapping['resource']] = $id;
                $resolvedQuery[$legacyKey] = $id;
                continue;
            }

            if (! array_key_exists($legacyKey, $query)) {
                continue;
            }
            $value = $query[$legacyKey];
            if (! is_scalar($value) || ! ctype_digit((string) $value) || (int) $value < 1) {
                continue;
            }
            $slug = $this->slugs->slugFor($mapping['resource'], (int) $value);
            if ($slug === null) {
                abort(404);
            }
            unset($query[$legacyKey]);
            $query[$slugKey] = $slug;
            $canonical = true;
            $resolved[$mapping['resource']] = (int) $value;
            $resolvedQuery[$legacyKey] = (int) $value;
        }

        if ($resolved) {
            $request->attributes->set('public_url_ids', $resolved);
            $request->attributes->set('public_url_query_ids', $resolvedQuery);
            foreach ($resolved as $resource => $id) {
                $request->attributes->set('public_url_'.$resource.'_id', $id);
            }
        }
        if ($canonical && $request->isMethod('GET')) {
            $target = rtrim($request->getBaseUrl(), '/').$request->getPathInfo();
            $target .= $query ? '?'.http_build_query($query) : '';

            return redirect()->to($target, 302);
        }

        return $next($request);
    }
}
