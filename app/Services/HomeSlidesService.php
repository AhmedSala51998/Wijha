<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class HomeSlidesService
{
    public function __construct(private readonly SiteSettingsService $siteSettingsService) {}

    public function defaultHomeSlides(bool $en): array
    {
        return $en ? [
            [
                'Explore the world your way',
                'Every journey starts',
                'with a destination.',
                'Find a flight or stay that fits your plans.',
                'https://images.unsplash.com/photo-1500534623283-312aade485b7?w=1800&q=85',
                '/search?kind=flight',
            ],
            [
                'Flights made simpler',
                'Your next journey',
                'is within reach.',
                'Browse destinations and plan your trip with ease.',
                'https://images.unsplash.com/photo-1436491865332-7a61a109cc05?w=1800&q=85',
                '/search?kind=flight',
            ],
            [
                'Stay somewhere special',
                'Find a place',
                'to call yours.',
                'Explore stays that match the way you travel.',
                'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=1800&q=85',
                '/search?kind=hotel',
            ],
            [
                'Time with family',
                'A stay for everyone',
                'planned your way.',
                'Choose rooms, adults and children for your next break.',
                'https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?w=1800&q=85',
                '/search?kind=hotel&stay_type=family',
            ],
            [
                'More than one stop',
                'One journey',
                'many destinations.',
                'Plan a route with several cities and compare your options.',
                'https://images.unsplash.com/photo-1488085061387-422e29b40080?w=1800&q=85',
                '/search?kind=flight',
            ],
            [
                'Travel with clarity',
                'Know your baggage',
                'before you book.',
                'Compare included weights and select additional bags when needed.',
                'https://images.unsplash.com/photo-1474302770737-173ee21bab63?w=1800&q=85',
                '/guide',
            ],
        ] : [
            [
                'اكتشف العالم على طريقتك',
                'كل رحلة تبدأ',
                'بوجهة.',
                'ابحث عن رحلة أو إقامة تناسب خطتك.',
                'https://images.unsplash.com/photo-1500534623283-312aade485b7?w=1800&q=85',
                '/search?kind=flight',
            ],
            [
                'سافر بخطوات أسهل',
                'رحلتك القادمة',
                'أقرب مما تتخيل.',
                'استكشف وجهات جديدة وخطط لرحلتك بكل سهولة.',
                'https://images.unsplash.com/photo-1436491865332-7a61a109cc05?w=1800&q=85',
                '/search?kind=flight',
            ],
            [
                'إقامة تناسبك',
                'مكان مميز',
                'لكل رحلة.',
                'اختر الإقامة المناسبة لوجهتك ووقتك.',
                'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=1800&q=85',
                '/search?kind=hotel',
            ],
            [
                'وقت يجمعكم',
                'إقامة للعائلة',
                'على طريقتكم.',
                'حدد الغرف والبالغين والأطفال واختر الإقامة المناسبة لكم.',
                'https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?w=1800&q=85',
                '/search?kind=hotel&stay_type=family',
            ],
            [
                'أكثر من وجهة',
                'رحلة واحدة',
                'وحكايات كثيرة.',
                'خطط لمسار يضم أكثر من مدينة وقارن اختياراتك.',
                'https://images.unsplash.com/photo-1488085061387-422e29b40080?w=1800&q=85',
                '/search?kind=flight',
            ],
            [
                'تفاصيل واضحة قبل السفر',
                'اعرف أمتعتك',
                'قبل الحجز.',
                'قارن الأوزان المشمولة وأضف حقائبك حسب احتياجك.',
                'https://images.unsplash.com/photo-1474302770737-173ee21bab63?w=1800&q=85',
                '/guide',
            ],
        ];
    }

    public function homeSlides(array $fallback, bool $en): array
    {
        $key = 'home_slides_'.($en ? 'en' : 'ar');
        $data = json_decode($this->siteSettingsService->siteContent()[$key] ?? '', true);

        return is_array($data) && $data ? $data : ($fallback ?: $this->defaultHomeSlides($en));
    }
}
