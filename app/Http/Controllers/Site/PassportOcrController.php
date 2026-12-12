<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\SiteContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Throwable;

final class PassportOcrController extends Controller
{
    public function recognize(
        Request $request,
        SiteContextService $siteContextService,
    ): JsonResponse {
        $csrf = (string) $request->input('csrf', '');
        abort_unless($csrf !== '' && hash_equals($siteContextService->csrf(), $csrf), 419);

        $validator = Validator::make($request->all(), [
            'image' => ['required', 'file', 'max:20480', 'mimetypes:image/jpeg,image/png,image/tiff,image/bmp,image/heif,image/webp,application/pdf'],
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'اختر صورة أو ملف PDF واضحًا لا يتجاوز حجمه 20 ميجابايت.'], 422)
                ->header('Cache-Control', 'no-store');
        }

        try {
            $url = trim((string) config('passport_ocr.local.url'));
            if ($url === '') {
                return response()->json(['message' => 'قارئ المستندات المحلي غير مثبت على الخادم.'], 503)
                    ->header('Cache-Control', 'no-store');
            }

            $upload = $request->file('image');
            $response = Http::acceptJson()
                ->withHeaders(['X-Wijha-OCR-Token' => (string) config('passport_ocr.local.token')])
                ->timeout((int) config('passport_ocr.local.timeout', 150))
                ->connectTimeout(8)
                ->attach('file', file_get_contents($upload->getRealPath()), $upload->getClientOriginalName())
                ->post($url);

            if (! $response->successful() || ! is_string($response->json('text'))) {
                throw new \RuntimeException('The local document reader did not return recognized text.');
            }

            return response()->json(['success' => true, 'text' => $response->json('text')])
                ->header('Cache-Control', 'no-store');
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'تعذرت قراءة الملف؛ جرّب صورة أوضح أو أكمل البيانات يدويًا.'], 502)
                ->header('Cache-Control', 'no-store');
        }
    }
}
