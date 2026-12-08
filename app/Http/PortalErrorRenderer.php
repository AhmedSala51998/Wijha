<?php

namespace App\Http;

use App\Services\PortalLayoutService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class PortalErrorRenderer
{
    public function __invoke(Throwable $error, Request $request): ?Response
    {
        if ($error instanceof HttpResponseException) {
            return $error->getResponse();
        }

        if ($request->routeIs('site.*') && ($error instanceof \DomainException || $error instanceof QueryException)) {
            $selectionError = $error instanceof \DomainException;
            $response = app(\Illuminate\Http\Response::class);
            $response->setStatusCode($selectionError ? 422 : 500);
            app(PortalLayoutService::class)->page(
                $selectionError ? 'راجع اختيار الرحلة' : 'خطأ في الاتصال',
                $selectionError
                    ? view('site.customer-response.respond.shell', ['e' => $error])
                    : view('site.customer-response.respond.shell-2', [
                        'en' => ($request->hasSession()
                            ? $request->session()->get('portal.lang', 'ar')
                            : 'ar') === 'en',
                    ]),
            );

            return $response;
        }

        if ($error instanceof HttpExceptionInterface || config('app.debug')) {
            return null;
        }
        $ref = bin2hex(random_bytes(5));
        Log::error('Wijha request failed', ['reference' => $ref, 'exception' => $error]);
        $en = ($request->hasSession() ? $request->session()->get('portal.lang', 'ar') : 'ar') === 'en';
        $headers = ['Cache-Control' => 'private, no-store'];
        if ($request->expectsJson()) {
            return response()->json(
                [
                    'error' => $en ? 'Could not complete this request. Try again shortly.' :
                        'تعذر إتمام الطلب الآن. حاول مرة أخرى بعد قليل.',
                    'reference' => $ref,
                ],
                500,
                $headers
            );
        }

        return response()->view(
            'errors.portal',
            [
                'ref' => $ref,
                'en' => $en,
                'isAdmin' => $request->is('admin/*'),
                'tab' => (string) $request->query('tab', ''),
                'base' => $request->getBasePath(),
            ],
            500,
            $headers
        );
    }
}
