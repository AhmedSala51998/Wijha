<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;

#[Scoped]
final class AdminPaymentMethodsService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly PaymentMethodCatalogService $catalog,
        private readonly AdminToolsService $adminToolsService,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function render(): array
    {
        $this->adminToolsService->adminRequire('payment_methods.view');

        return [$this->views->make('admin.payment-methods.screen', [
            'methods' => $this->catalog->all(),
            'siteContextService' => $this->siteContextService,
            'adminToolsService' => $this->adminToolsService,
            'language' => $this->siteContextService->currentLanguage(),
            'canUpdate' => $this->adminToolsService->adminCan('admin.actions.payment_method.update'),
            'canCreate' => $this->adminToolsService->adminCan('admin.actions.payment_method.create'),
            'canDelete' => $this->adminToolsService->adminCan('admin.actions.payment_method.delete'),
        ])];
    }

    public function save(): void
    {
        $this->adminToolsService->adminRequire('payment_methods.manage');
        $operation = (string) ($this->request->post('operation') ?? '');
        $methods = $this->catalog->all();

        try {
            if ($operation === 'add') {
                $code = strtolower(trim((string) ($this->request->post('code') ?? '')));
                $nameAr = trim((string) ($this->request->post('name_ar') ?? ''));
                $nameEn = trim((string) ($this->request->post('name_en') ?? ''));
                $hintAr = trim((string) ($this->request->post('hint_ar') ?? ''));
                $hintEn = trim((string) ($this->request->post('hint_en') ?? ''));
                if (! preg_match('/^[a-z][a-z0-9_-]{1,15}$/D', $code)
                    || mb_strlen($nameAr) < 2 || mb_strlen($nameAr) > 80
                    || mb_strlen($nameEn) < 2 || mb_strlen($nameEn) > 80
                    || mb_strlen($hintAr) > 160 || mb_strlen($hintEn) > 160
                    || $this->methodIndex($methods, $code) !== null) {
                    throw new \DomainException('راجع رمز الطريقة واسمها بالعربي والإنجليزي.');
                }
                $methods[] = [
                    'code' => $code,
                    'name_ar' => $nameAr,
                    'name_en' => $nameEn,
                    'hint_ar' => $hintAr,
                    'hint_en' => $hintEn,
                    'enabled' => (($this->request->post('enabled') ?? null) !== null),
                    'icon' => 'generic',
                ];
                $this->assertHasEnabledMethod($methods);
                $this->catalog->save($methods);
                $this->siteContextService->flash('تمت إضافة طريقة الدفع.');

                return;
            }

            $code = (string) ($this->request->post('code') ?? '');
            $index = $this->methodIndex($methods, $code);
            if ($index === null) {
                throw new \DomainException('طريقة الدفع غير موجودة.');
            }

            if ($operation === 'remove') {
                $used = $this->connection->table('payments')->where('method', $code)->exists();
                if ($used) {
                    throw new \DomainException('استخدم التعطيل بدل الحذف؛ توجد حجوزات مرتبطة بهذه الطريقة.');
                }
                unset($methods[$index]);
                $this->assertHasEnabledMethod($methods);
                $this->catalog->save($methods);
                $this->siteContextService->flash('تم حذف طريقة الدفع.');

                return;
            }

            if ($operation !== 'update') {
                throw new \DomainException('الإجراء غير صحيح.');
            }

            $nameAr = trim((string) ($this->request->post('name_ar') ?? ''));
            $nameEn = trim((string) ($this->request->post('name_en') ?? ''));
            $hintAr = trim((string) ($this->request->post('hint_ar') ?? ''));
            $hintEn = trim((string) ($this->request->post('hint_en') ?? ''));
            if (mb_strlen($nameAr) < 2 || mb_strlen($nameAr) > 80
                || mb_strlen($nameEn) < 2 || mb_strlen($nameEn) > 80
                || mb_strlen($hintAr) > 160 || mb_strlen($hintEn) > 160) {
                throw new \DomainException('راجع الاسم والوصف بالعربي والإنجليزي.');
            }
            $methods[$index]['name_ar'] = $nameAr;
            $methods[$index]['name_en'] = $nameEn;
            $methods[$index]['hint_ar'] = $hintAr;
            $methods[$index]['hint_en'] = $hintEn;
            $methods[$index]['enabled'] = (($this->request->post('enabled') ?? null) !== null);
            $this->assertHasEnabledMethod($methods);
            $this->catalog->save($methods);
            $this->siteContextService->flash('تم حفظ إعدادات طريقة الدفع.');
        } catch (\DomainException $error) {
            $this->siteContextService->flash($error->getMessage());
        }
    }

    private function methodIndex(array $methods, string $code): ?int
    {
        foreach ($methods as $index => $method) {
            if (($method['code'] ?? null) === $code) {
                return $index;
            }
        }

        return null;
    }

    private function assertHasEnabledMethod(array $methods): void
    {
        if (! array_filter($methods, static fn (array $method): bool => ! empty($method['enabled']))) {
            throw new \DomainException('يجب إبقاء طريقة دفع واحدة على الأقل مفعّلة.');
        }
    }
}
