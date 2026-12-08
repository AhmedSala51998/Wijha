<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;

#[Scoped]
final class AdminSlideRenderService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly AdminToolsService $adminToolsService,
        private readonly TravelBookingService $travelBookingService,
        private readonly HomeSlidesService $homeSlidesService,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function adminSlideRender(): array
    {
        $panels = [];
        $lang = ($this->request->query('slide_lang') ?? 'ar') === 'en' ? 'en' : 'ar';
        $slides = $this->homeSlidesService->homeSlides([], $lang === 'en');
        $index = (int) ($this->request->query('slide_index') ?? -1);
        $edit = $slides[$index] ?? null;
        $responseData = [];
        $responseData['box'] = [
            'adminToolsService' => $this->adminToolsService,
            'lang' => $lang ?? null,
            'index' => $index ?? null,
        ];
        foreach ([
            'eyebrow' => 'العبارة العلوية',
            'title' => 'عنوان الشريحة',
            'accent' => 'تكملة العنوان',
            'description' => 'الوصف',
            'image' => 'رابط الصورة HTTPS',
            'target' => 'رابط زر الشريحة داخل الموقع',
        ] as $pos => $label) {
            $fields = ['eyebrow', 'title', 'accent', 'description', 'image', 'target'];
            $n = array_search($pos, $fields, true);
            $responseData['label-rows1'][] = [
                'label' => $label ?? null,
                'pos' => $pos ?? null,
                'edit' => $edit ?? null,
                'n' => $n ?? null,
            ];
        }
        $responseData['btn'] = [
            'edit' => $edit ?? null,
            'slides' => $slides ?? null,
            'lang' => $lang ?? null,
        ];
        foreach ($slides as $i => $slide) {
            $responseData['slide-rows2'][] = [
                'i' => $i ?? null,
                'slide' => $slide ?? null,
                'lang' => $lang ?? null,
                'adminToolsService' => $this->adminToolsService,
            ];
        }
        $responseData['content'] = true;
        $panels[] = $this->views->make(
            'admin.slide-render.admin-slide-render.panel',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }

    public function adminSlideSave(): never
    {
        try {
            $lang = ($this->request->post('slide_lang') ?? 'ar') === 'en' ? 'en' : 'ar';
            $key = 'home_slides_'.$lang;
            $slides = $this->homeSlidesService->homeSlides([], $lang === 'en');
            $index = (int) ($this->request->post('slide_index') ?? -1);
            $operation = (string) ($this->request->post('operation') ?? 'save');
            if ($operation === 'remove') {
                if (! isset($slides[$index]) || count($slides) <= 1) {
                    throw new \DomainException('يجب الاحتفاظ بشريحة واحدة على الأقل.');
                }
                array_splice($slides, $index, 1);
            } elseif ($operation === 'up') {
                if ($index > 0 && isset($slides[$index])) {
                    [$slides[$index - 1], $slides[$index]] = [$slides[$index], $slides[$index - 1]];
                }
            } else {
                $slide = [];
                foreach (['eyebrow', 'title', 'accent', 'description'] as $field) {
                    $v = trim((string) ($this->request->post($field) ?? ''));
                    if ($v === '' || mb_strlen($v) > 500) {
                        throw new \DomainException('أكمل نصوص الشريحة، حتى 500 حرف لكل حقل.');
                    }
                    $slide[] = $v;
                }
                $image = trim((string) ($this->request->post('image') ?? ''));
                $target = trim((string) ($this->request->post('target') ?? ''));
                if (! filter_var($image, FILTER_VALIDATE_URL)
                    || ! str_starts_with($image, 'https://')
                    || strlen($image) > 500
                    || ! preg_match('~^/(?:[a-z0-9/-]*)?(?:[?#].*)?$~iD', $target)
                    || str_starts_with($target, '//')
                    || str_starts_with($target, '/?')
                    || str_starts_with($target, '/index.php?')
                    || str_contains($target, '\\')
                    || str_contains($target, "\n")
                    || strlen($target) > 500) {
                    throw new \DomainException(
                        'رابط الصورة HTTPS، ورابط الزر مسار داخل الموقع مثل /search?kind=hotel'
                    );
                }
                $slide[] = $image;
                $slide[] = $target;
                if ($index < 0) {
                    if (count($slides) >= 12) {
                        throw new \DomainException('الحد الأقصى 12 شريحة لكل لغة.');
                    }
                    $slides[] = $slide;
                } elseif (isset($slides[$index])) {
                    $slides[$index] = $slide;
                } else {
                    throw new \DomainException('الشريحة غير موجودة.');
                }
            }
            $serialized = json_encode(array_values($slides), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (strlen($serialized) > 60000) {
                throw new \DomainException('نصوص الشرائح طويلة جدًا؛ قلّل طولها.');
            }
            $this->connection->beginTransaction();
            $this->connection->table('site_content')
                ->upsert([
                    'content_key' => $key,
                    'content_value' => $serialized,
                ], ['content_key'], [
                    'content_value',
                ]);
            $this->adminToolsService->adminAudit('slides', $lang, $operation);
            $this->connection->commit();
            $this->siteContextService->flash('تم حفظ شرائح الرئيسية.');
        } catch (\DomainException $e) {
            $this->siteContextService->flash($e->getMessage());
        }
        $this->travelBookingService->redirect('/admin/slides?slide_lang='.($lang ?? 'ar'));
    }
}
