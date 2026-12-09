<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Mpdf\Mpdf;

#[Scoped]
final class PdfDocumentService
{
    public function __construct(private readonly Factory $views) {}

    /** Render a Blade view as an A4 PDF attachment. */
    public function fromView(string $view, array $data, string $language = 'ar'): string
    {
        $stage = 'prepare-temp-directory';
        try {
            $temporaryDirectory = storage_path('app/mpdf-temp');
            if (! is_dir($temporaryDirectory)
                && ! mkdir($temporaryDirectory, 0775, true)
                && ! is_dir($temporaryDirectory)) {
                throw new \RuntimeException('Could not create the temporary PDF directory.');
            }
            if (! is_writable($temporaryDirectory)) {
                throw new \RuntimeException('The temporary PDF directory is not writable.');
            }

            $stage = 'initialize-mpdf';
            $pdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'default_font' => 'dejavusans',
                'autoScriptToLang' => true,
                'autoLangToFont' => true,
                'tempDir' => $temporaryDirectory,
            ]);
            $pdf->SetDirectionality($language === 'en' ? 'ltr' : 'rtl');
            $pdf->SetTitle($language === 'en' ? 'Wijha travel document' : 'مستند وجهة');
            $pdf->SetAuthor('Wijha');

            $stage = 'render-blade-view';
            $html = $this->views->make($view, $data)->render();

            $stage = 'prepare-svg-images';
            $html = $this->inlineSvgImages($html);

            $stage = 'write-pdf-html';
            $pdf->WriteHTML($html);

            $stage = 'serialize-pdf';
            $contents = $pdf->Output('', 'S');
            if (! is_string($contents) || ! str_starts_with($contents, '%PDF-')) {
                throw new \RuntimeException('mPDF returned an empty or malformed PDF document.');
            }

            return $contents;
        } catch (\Throwable $error) {
            logger()->error('Booking document PDF generation failed.', [
                'view' => $view,
                'language' => $language,
                'stage' => $stage,
                'exception' => $error::class,
                'message' => $error->getMessage(),
            ]);

            throw new \RuntimeException(
                'PDF generation failed for '.$view.' during '.$stage.': '.$error->getMessage(),
                (int) $error->getCode(),
                $error,
            );
        }
    }

    /** mPDF accepts embedded data URIs for raster images, while inline SVG is supported separately. */
    private function inlineSvgImages(string $html): string
    {
        $converted = preg_replace_callback(
            '~<img\b[^>]*?src=["\']data:image/svg\+xml;base64,([A-Za-z0-9+/=]+)["\'][^>]*?/?>~i',
            static function (array $matches): string {
                $svg = base64_decode($matches[1], true);
                if (! is_string($svg) || ! preg_match('/^\s*<svg\b/i', $svg)) {
                    throw new \RuntimeException('The invoice QR image contains invalid SVG data.');
                }

                $svg = preg_replace_callback(
                    '/<svg\b[^>]*>/i',
                    static function (array $tag): string {
                        $openingTag = rtrim($tag[0]);
                        $selfClosing = str_ends_with($openingTag, '/>');
                        $openingTag = preg_replace('/\s*\/?\s*>$/', '', $openingTag) ?? $openingTag;
                        if (! preg_match('/\bwidth\s*=/i', $openingTag)) {
                            $openingTag .= ' width="132"';
                        }
                        if (! preg_match('/\bheight\s*=/i', $openingTag)) {
                            $openingTag .= ' height="132"';
                        }

                        return $openingTag.($selfClosing ? '/>' : '>');
                    },
                    $svg,
                    1,
                ) ?? $svg;

                return '<div style="width:142px;height:142px">'.$svg.'</div>';
            },
            $html,
        );

        if (! is_string($converted)) {
            throw new \RuntimeException('Could not prepare embedded SVG images for the PDF.');
        }

        return $converted;
    }
}
