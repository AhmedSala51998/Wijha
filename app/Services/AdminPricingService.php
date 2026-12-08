<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;

#[Scoped]
final class AdminPricingService
{
    public function __construct(
        private readonly CatalogTranslations $translations,
        private readonly ConnectionInterface $connection,
        private readonly AdminToolsService $adminToolsService,
        private readonly TravelBookingService $travelBookingService,
        private readonly PricingBaggageService $pricingBaggageService,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function adminBaggageFields(bool $english = false): array
    {
        return $english ? [
            'bag_price' => 'Extra bag price (SAR)',
            'kg_price' => 'Extra kilogram price (SAR)',
            'bag_weight' => 'Extra bag weight (kg)',
            'max_bags' => 'Maximum extra bags per passenger per flight',
            'max_kilos' => 'Maximum extra kilograms per passenger per flight',
        ] : [
            'bag_price' => 'سعر الحقيبة الإضافية بالريال',
            'kg_price' => 'سعر الكيلو الإضافي بالريال',
            'bag_weight' => 'وزن الحقيبة الإضافية بالكيلو',
            'max_bags' => 'أقصى حقائب إضافية للمسافر لكل رحلة',
            'max_kilos' => 'أقصى كيلو إضافي للمسافر لكل رحلة',
        ];
    }

    public function adminPricingFields(bool $english = false): array
    {
        return $english ? [
            'economy_factor' => 'Economy fare price factor',
            'premium_factor' => 'Premium economy price factor',
            'business_factor' => 'Business fare price factor',
            'first_factor' => 'First class price factor',
            'child_factor' => 'Child fare factor compared with adult fare',
            'infant_factor' => 'Infant fare factor compared with adult fare',
        ] : [
            'economy_factor' => 'معامل السعر للسياحية',
            'premium_factor' => 'معامل السياحية المميزة',
            'business_factor' => 'معامل الأعمال',
            'first_factor' => 'معامل الأولى',
            'child_factor' => 'معامل سعر الطفل مقارنة بالبالغ',
            'infant_factor' => 'معامل سعر الرضيع مقارنة بالبالغ',
        ];
    }

    public function adminPricingRender(): array
    {
        $english = $this->request->query('lang', $this->siteContextService->currentLanguage()) === 'en';
        $panels = [];
        $rules = $this->pricingBaggageService->pricingRules();
        $responseData = [];
        $responseData['box'] = ['adminToolsService' => $this->adminToolsService];
        foreach ($this->adminPricingFields($english) as $key => $label) {
            $labelViewIndex1 = ($labelViewIndex1 ?? -1) + 1;
            $responseData['label-rows1'][$labelViewIndex1]['label'] = [
                'label' => $label ?? null,
                'key' => $key ?? null,
                'rules' => $rules ?? null,
            ];
        }
        $responseData['btn'] = true;
        $id = max(0, (int) ($this->request->query('baggage_offer') ?? 0));
        $r = $this->pricingBaggageService->baggageRates($id);
        $responseData['box-2'] = true;
        $panels[] = $this->views->make(
            'admin.pricing.admin-pricing-render.panel',
            ['sections' => $responseData ?? []],
        );
        foreach ($this->connection->table('offers')
            ->select('id', 'title')
            ->where('kind', 'flight')
            ->orderByRaw('title')
            ->get()
            ->map(static fn (object $row): array => (array) $row) as $o) {
            $panels[] = $this->views->make(
                'admin.pricing.admin-pricing-render.option',
                ['o' => $o ?? null, 'id' => $id ?? null]
            );
        }
        $responseData = [];
        $responseData['btn-2'] = [
            'id' => $id ?? null,
            'r' => $r ?? null,
            'adminToolsService' => $this->adminToolsService,
        ];
        foreach ($this->adminBaggageFields($english) as $key => $label) {
            $labelViewIndex1 = ($labelViewIndex1 ?? -1) + 1;
            $responseData['label-rows1'][$labelViewIndex1]['label-2'] = ['label' => $label ?? null, 'key' => $key ?? null, 'r' => $r ?? null];
        }
        $responseData['btn-3'] = ['id' => $id ?? null, 'adminToolsService' => $this->adminToolsService];
        $panels[] = $this->views->make(
            'admin.pricing.admin-pricing-render.panel-3',
            ['sections' => $responseData ?? []],
        );
        foreach ($this->connection->table('default_fares')
            ->get()
            ->map(static fn (object $row): array => (array) $row) as $row) {
            $key = $row['fare_key'];
            $responseData = [];
            $responseData['form-grid'] = ['row' => $row ?? null];
            $fareLabels = $english ? [
                'name' => 'Fare name',
                'extra' => 'Price increase',
                'cabin_bag' => 'Cabin baggage weight',
                'checked_bag' => 'Checked baggage weight',
                'cancel' => 'Cancellation policy',
                'change' => 'Change policy',
                'seat' => 'Seat policy',
            ] : [
                'name' => 'اسم الفئة',
                'extra' => 'زيادة السعر',
                'cabin_bag' => 'وزن المقصورة',
                'checked_bag' => 'الوزن المشحون',
                'cancel' => 'سياسة الإلغاء',
                'change' => 'سياسة التغيير',
                'seat' => 'سياسة المقعد',
            ];
            foreach ($fareLabels as $field => $label) {
                $labelViewIndex1 = ($labelViewIndex1 ?? -1) + 1;
                $value = $row[match ($field) {
                    'cancel' => 'cancel_policy',
                    'change' => 'change_policy',
                    'seat' => 'seat_policy',
                    default => $field,
                }];
                $numeric = in_array($field, ['extra', 'cabin_bag', 'checked_bag']);
                $responseData['label-rows1'][$labelViewIndex1]['label-3'] = [
                    'label' => $label ?? null,
                    'key' => $key ?? null,
                    'field' => $field ?? null,
                    'englishField' => ($column = match ($field) {
                        'cancel', 'change', 'seat' => $field.'_policy_en',
                        default => $field.'_en',
                    }),
                    'englishValue' => $row[$column] ?? '',
                    'numeric' => $numeric ?? null,
                    'value' => $value ?? null,
                ];
            }
            $responseData['content'] = true;
            $panels[] = $this->views->make(
                'admin.pricing.admin-pricing-render.panel-4',
                ['sections' => $responseData ?? []],
            );
        }
        $panels[] = $this->views->make('admin.pricing.admin-pricing-render.btn-4');

        return $panels;
    }

    public function adminPricingSave(): never
    {
        try {
            $this->pricingBaggageService->pricingRules();
            $kind = (string) ($this->request->post('pricing_kind') ?? '');
            $this->connection->beginTransaction();
            if ($kind === 'rules') {
                $values = [];
                foreach ($this->adminPricingFields() as $key => $label) {
                    $v = $this->request->post($key) ?? '';
                    if (! is_scalar($v) || ! is_numeric($v) || (float) $v < 0 || (float) $v > 10
                        || ! in_array($key, ['child_factor', 'infant_factor']) && (float) $v <= 0) {
                        throw new \DomainException(
                            ('راجع معاملات التسعير: من صفر إلى 10، ومعاملات درجات السفر '
                                .'أكبر من صفر.')
                        );
                    }
                    $values[] = round((float) $v, 3);
                }
                $this->connection->table('pricing_rules')
                    ->where('id', 1)
                    ->update(array_combine(['economy_factor', 'premium_factor', 'business_factor',
                        'first_factor', 'child_factor', 'infant_factor'], $values));
            } elseif ($kind === 'bags') {
                $id = (int) ($this->request->post('offer_id') ?? 0);
                if ($id < 0) {
                    throw new \DomainException('رحلة غير صحيحة.');
                }
                if ($id > 0) {

                    $q = $this->connection->table('offers')
                        ->select('id')
                        ->where('id', $id)
                        ->where('kind', 'flight')
                        ->get()
                        ->map(static fn (object $row): array => (array) $row);
                    if (! (array_values($q->first(null, []))[0] ?? false)) {
                        throw new \DomainException('الرحلة غير موجودة.');
                    }
                }
                if ($id > 0 && (($this->request->post('remove') ?? null) !== null)) {
                    $this->connection->table('baggage_rates')
                        ->where('offer_id', $id)
                        ->delete();
                } else {
                    $values = [$id];
                    foreach ($this->adminBaggageFields() as $key => $label) {
                        $v = $this->request->post($key) ?? '';
                        $max = match ($key) {
                            'bag_price', 'kg_price' => 100000,
                            'bag_weight' => 100,
                            'max_bags' => 10,
                            'max_kilos' => 100,
                        };
                        if (! is_scalar($v) || ! is_numeric($v) || (float) $v < 0
                            || (float) $v > $max
                            || ! in_array($key, ['bag_price', 'kg_price']) && (float) $v != (int) $v
                            || $key === 'bag_weight' && (int) $v < 1) {
                            throw new \DomainException('راجع أسعار الأمتعة والأوزان والحدود.');
                        }
                        $values[] = in_array($key, ['bag_price', 'kg_price']) ? round((float) $v, 2) : (int) $v;
                    }
                    $this->connection->table('baggage_rates')
                        ->upsert(array_combine(['offer_id', 'bag_price', 'kg_price', 'bag_weight', 'max_bags',
                            'max_kilos'], $values), ['offer_id'], ['bag_price', 'kg_price', 'bag_weight',
                                'max_bags', 'max_kilos']);
                }
            } elseif ($kind === 'fares') {
                foreach (['light', 'standard', 'value', 'flex'] as $key) {
                    $row = $this->request->post('fares')[$key] ?? [];
                    $values = [];
                    foreach (['name', 'cancel', 'change', 'seat'] as $field) {
                        $v = trim((string) ($row[$field] ?? ''));
                        if ($v === '' || mb_strlen($v) > ($field === 'name' ? 100 : 180)) {
                            throw new \DomainException('أكمل أسماء وسياسات الفئات.');
                        }
                        $values[] = $v;
                    }
                    $previous = (array) $this->connection->table('default_fares')->where('fare_key', $key)->first();
                    $english = [];
                    foreach (array_keys(config('catalog.tables.default_fares.fields')) as $index => $field) {
                        $column = $field.'_en';
                        $english[$column] = $this->translations->forWrite(
                            $values[$index], $row[$column] ?? null, $previous[$field] ?? null, $previous[$column] ?? null,
                        );
                    }
                    $nums = [];
                    foreach (['extra' => 100000, 'cabin_bag' => 100, 'checked_bag' => 100] as $field => $max) {
                        $v = $row[$field] ?? '';
                        if (! is_scalar($v) || ! is_numeric($v) || (float) $v < 0
                            || (float) $v > $max
                            || $field !== 'extra' && (float) $v != (int) $v) {
                            throw new \DomainException('راجع زيادات الفئات والأوزان.');
                        }
                        $nums[] = (float) $v;
                    }
                    $this->connection->table('default_fares')
                        ->where('fare_key', $key)
                        ->update(array_combine(['name', 'cancel_policy', 'change_policy', 'seat_policy',
                            'extra', 'cabin_bag', 'checked_bag'], [...$values, ...$nums]) + $english);
                }
            } else {
                throw new \DomainException('إجراء تسعير غير صحيح.');
            }
            $this->adminToolsService->adminAudit('pricing', $kind, 'تحديث إعدادات التسعير والأمتعة');
            $this->connection->commit();
            $this->siteContextService->flash('تم حفظ إعدادات التسعير. الحجوزات السابقة لم تتغير.');
        } catch (\DomainException $e) {
            if ($this->connection->transactionLevel()) {
                $this->connection->rollBack();
            }
            $this->siteContextService->flash($e->getMessage());
        }
        $this->travelBookingService->redirect('/admin/pricing');
    }
}
