<?php

use App\Console\Commands\CaptureInstallmentBooking;
use App\Console\Commands\ImportSettings;
use App\Console\Commands\DepreciateFixedAssets;
use Illuminate\Console\Scheduling\Schedule;
use App\Console\Commands\TravelWorker;
use App\Http\Middleware\AuthorizeAdministration;
use App\Http\Middleware\AuthorizeAdminPermission;
use App\Http\Middleware\InitializeSite;
use App\Http\Middleware\PortalSession;
use App\Http\Middleware\ResolvePublicUrlSlugs;
use App\Http\Middleware\TranslateAdminInterface;
use App\Http\PortalErrorRenderer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(using: static function () {
        Route::middleware([InitializeSite::class, ResolvePublicUrlSlugs::class])->group(base_path('routes/web.php'));
        Route::middleware([ResolvePublicUrlSlugs::class, AuthorizeAdministration::class,
            AuthorizeAdminPermission::class, TranslateAdminInterface::class])
            ->group(base_path('routes/admin.php'));
        Route::group([], base_path('routes/resources.php'));
    })
    ->withMiddleware(static function (Middleware $middleware) {
        $middleware->validateCsrfTokens(except: ['webhooks/tamara']);
        $middleware->append([
            PortalSession::class,
        ]);
        $middleware->remove([
            TrimStrings::class,
            ConvertEmptyStringsToNull::class,
        ]);
    })
    ->withExceptions(static function (Exceptions $exceptions) {
        $exceptions->render(static fn (Throwable $error, Request $request) => (new PortalErrorRenderer)($error,
            $request));
    })
    ->withCommands([TravelWorker::class, ImportSettings::class, DepreciateFixedAssets::class,
        CaptureInstallmentBooking::class, \App\Console\Commands\TranslateCatalog::class])
    ->withSchedule(static function (Schedule $schedule): void {
        $schedule->command('travel:work')->everyMinute()->withoutOverlapping();
        $schedule->command('accounting:depreciate-assets')->monthlyOn(1, '01:10')->withoutOverlapping();
    })
    ->create();
