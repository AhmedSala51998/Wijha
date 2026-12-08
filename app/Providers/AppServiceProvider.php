<?php

namespace App\Providers;

use App\Auth\AdminUserProvider;
use App\Models\AdminStaff;
use App\View\PortalBladeEngine;
use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Http\Response;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;

final class AppServiceProvider extends ServiceProvider
{
    public function boot(BladeCompiler $blade, AuthManager $auth, Gate $gate): void
    {
        $auth->provider('wijha-admin', fn () => $this->app->make(AdminUserProvider::class));
        $gate->define('admin-permission', static fn (AdminStaff $staff, string $permission): bool => $staff
            ->mayAccess($permission));

        $this->app['config']->set('excel.imports.read_only', false);
        $this->app['config']->set('excel.transactions.handler', 'null');

        $this->app->make('view.engine.resolver')->register('blade', function () use ($blade) {
            $engine = new PortalBladeEngine($blade, $this->app->make('files'));
            $this->app->terminating($engine->forgetCompiledOrNotExpired(...));

            return $engine;
        });

        // Readable template indentation must not add text nodes to the original interface.
        $blade->prepareStringsForCompilationUsing(static function (string $source): string {
            $marker = "{{-- @preserve-markup --}}\n";
            if (! str_starts_with($source, $marker)) {
                return $source;
            }
            $markup = substr($source, strlen($marker));
            $normalized = '';
            $insideTag = false;
            $quote = null;
            $length = strlen($markup);
            for ($index = 0; $index < $length; $index++) {
                $char = $markup[$index];
                if (! $insideTag) {
                    $next = $markup[$index + 1] ?? '';
                    $tagStart = $char === '<' && (ctype_alpha($next)
                        || $next === '/' && ctype_alpha($markup[$index + 2] ?? ''));
                    if ($tagStart) {
                        $insideTag = true;
                    } elseif ($char === "\n") {
                        while (($markup[$index + 1] ?? '') === ' ' || ($markup[$index + 1] ?? '') === "\t") {
                            $index++;
                        }
                        continue;
                    }
                }

                if ($insideTag && $char === "\n") {
                    $normalized .= ' ';
                    while (($markup[$index + 1] ?? '') === ' ' || ($markup[$index + 1] ?? '') === "\t") {
                        $index++;
                    }
                    continue;
                }

                $normalized .= $char;
                if ($insideTag) {
                    if ($quote !== null) {
                        if ($char === $quote) {
                            $quote = null;
                        }
                    } elseif ($char === '"' || $char === "'") {
                        $quote = $char;
                    } elseif ($char === '>') {
                        $insideTag = false;
                    }
                }
            }
            $markup = $normalized;

            return preg_replace('/(?<=\w)(?=@(?:if|elseif|else|endif)\()/u', '<?php ?>', $markup);
        });
    }

    public function register(): void
    {
        $this->app->scoped(Response::class, static fn () => new Response);
    }
}
