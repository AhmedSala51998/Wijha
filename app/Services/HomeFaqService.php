<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class HomeFaqService
{
    public function __construct(private readonly SiteSettingsService $siteSettingsService) {}

    public function defaultHomeFaq(): array
    {
        return [
            [
                'هل الأسعار حقيقية؟',
                'Are these real prices?',
                ('لا، الأسعار من إعدادات الإدارة، والحجوزات والدفع في النسخة '
                    .'الحالية تجريبية.'),
                (('No. Prices are configured by the administrator; bookings and '
                    .'payment in ')
                    .'this version are demos.'),
            ],
            [
                'هل يصدر الموقع تذاكر سفر فعلية؟',
                'Does the site issue real travel tickets?',
                'لا. الطلبات ومستنداتها تجريبية وليست تذاكر صادرة من شركة طيران.',
                ('No. Bookings and downloadable documents are demos, not '
                    .'airline issued tickets.'),
            ],
            [
                'كيف أبحث عن فندق؟',
                'How do I search for a hotel?',
                ('اختر تبويب الفنادق، ثم أدخل المدينة وتاريخ الوصول والمغادرة '
                    .'وعدد الضيوف.'),
                ('Choose Hotels, then enter the city, check in and check out '
                    .'dates, and guest count.'),
            ],
            [
                'كيف أعرف المقاعد المتبقية؟',
                'How do I check remaining seats?',
                ('اختر تاريخ السفر في تفاصيل الرحلة لعرض العدد المتبقي ضمن '
                    .'السعة التجريبية.'),
                ('Select a travel date on the flight page to see the remaining '
                    .'demo seat count.'),
            ],
            [
                'أين أجد طلباتي؟',
                'Where can I find my bookings?',
                'سجّل دخولك ثم افتح صفحة طلباتي لمراجعة تفاصيل حجوزاتك التجريبية.',
                'Sign in and open My bookings to review your demo orders.',
            ],
            [
                'هل الدفع حقيقي؟',
                'Is payment real?',
                'لا. خيارات الدفع في هذه النسخة توضيحية ولا تنفذ عملية دفع فعلية.',
                ('No. Payment options in this version are illustrative and do '
                    .'not charge you.'),
            ],
        ];
    }

    public function homeFaq(): array
    {
        $value = $this->siteSettingsService->siteContent()['home_faq'] ?? null;
        if ($value === null) {
            return $this->siteSettingsService->adminSchemaReady() ? [] : $this->defaultHomeFaq();
        }
        $rows = json_decode($value, true);

        return is_array($rows) ? $rows : ($this->siteSettingsService->adminSchemaReady() ? [] : $this
            ->defaultHomeFaq());
    }
}
