<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class TranslateAdminInterface
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (! $request->is('admin/*') || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }

        $translations = __('admin.translations');
        if (! is_array($translations) || $translations === []) {
            return $response;
        }

        $content = (string) $response->getContent();
        $protected = [];
        $content = preg_replace_callback('~<(script|style|textarea)\b[^>]*>.*?</\1>~is',
            static function (array $match) use (&$protected): string {
                $key = '%%ADMIN_TRANSLATION_PROTECTED_'.count($protected).'%%';
                $protected[$key] = $match[0];
                return $key;
            }, $content) ?? $content;

        $content = preg_replace_callback('~<[^>]+data-admin-content[^>]*>.*?</[^>]+>~is',
            static function (array $match) use (&$protected): string {
                $key = '%%ADMIN_TRANSLATION_PROTECTED_'.count($protected).'%%';
                $protected[$key] = $match[0];
                return $key;
            }, $content) ?? $content;

        $content = preg_replace_callback('~>([^<>]+)<~u', function (array $match) use ($translations): string {
            return '>'.$this->translateText($match[1], $translations).'<';
        }, $content) ?? $content;

        $content = preg_replace_callback('~\b(placeholder|aria-label|title|alt)=("|\')(.*?)\2~isu',
            function (array $match) use ($translations): string {
                return $match[1].'='.$match[2].$this->translateText($match[3], $translations).$match[2];
            }, $content) ?? $content;

        $response->setContent(strtr($content, $protected));

        return $response;
    }

    private function translateText(string $text, array $translations): string
    {
        // Translate complete phrases before individual words so a long label does not
        // become a mixed-language fragment. Match flexible whitespace across Blade line wraps.
        $ordered = $translations;
        uksort($ordered, static fn ($a, $b): int => strlen((string) $b) <=> strlen((string) $a));
        $normalizedText = preg_replace('/\\s+/u', ' ', $text) ?? $text;
        foreach ($ordered as $source => $target) {
            $source = trim((string) $source);
            $normalizedSource = preg_replace('/\\s+/u', ' ', $source) ?? $source;
            if (! str_contains($text, $source) && ! str_contains($normalizedText, $normalizedSource)) {
                continue;
            }
            $pattern = str_replace(' ', '\\s+', preg_quote($normalizedSource, '/'));
            $pattern = '/(?<![\\p{L}\\p{N}])'.$pattern.'(?![\\p{L}\\p{N}])/u';
            $text = preg_replace($pattern, (string) $target, $text) ?? $text;
            $normalizedText = preg_replace($pattern, (string) $target, $normalizedText) ?? $normalizedText;
        }

        return $text;
    }
}
