<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;

#[Scoped]
final class AdminFaqRenderService
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly AdminToolsService $adminToolsService,
        private readonly TravelBookingService $travelBookingService,
        private readonly HomeFaqService $homeFaqService,
        private readonly SiteContextService $siteContextService,
        private readonly Request $request,
        private readonly Factory $views,
    ) {}

    public function adminFaqRender(): array
    {
        $panels = [];
        $rows = $this->homeFaqService->homeFaq();
        $index = (int) ($this->request->query('faq_index') ?? -1);
        $edit = $rows[$index] ?? null;
        $responseData = [];
        $responseData['box'] = [
            'adminToolsService' => $this->adminToolsService,
            'edit' => $edit ?? null,
            'rows' => $rows ?? null,
            'index' => $index ?? null,
        ];
        foreach ([
            'question_ar' => 'السؤال بالعربية',
            'question_en' => 'السؤال بالإنجليزية',
            'answer_ar' => 'الإجابة بالعربية',
            'answer_en' => 'الإجابة بالإنجليزية',
        ] as $field => $label) {
            $pos = array_search(
                $field,
                ['question_ar', 'question_en', 'answer_ar', 'answer_en'],
                true
            );
            $responseData['label-rows1'][] = [
                'label' => $label ?? null,
                'field' => $field ?? null,
                'edit' => $edit ?? null,
                'pos' => $pos ?? null,
            ];
        }
        $responseData['btn'] = ['edit' => $edit ?? null, 'rows' => $rows ?? null];
        foreach ($rows as $i => $row) {
            $responseData['row-rows2'][] = [
                'i' => $i ?? null,
                'row' => $row ?? null,
                'adminToolsService' => $this->adminToolsService,
            ];
        }
        $responseData['empty'] = ['rows' => $rows ??
            null];
        $panels[] = $this->views->make(
            'admin.faq-render.admin-faq-render.panel',
            ['sections' => $responseData ?? []],
        );

        return $panels;
    }

    public function adminFaqSave(): never
    {
        try {
            $rows = $this->homeFaqService->homeFaq();
            $index = (int) ($this->request->post('faq_index') ?? -1);
            $op = (string) ($this->request->post('operation') ?? 'save');
            if ($op === 'remove') {
                if (! isset($rows[$index])) {
                    throw new \DomainException('السؤال غير موجود.');
                }
                array_splice($rows, $index, 1);
            } elseif ($op === 'up') {
                if ($index > 0 && isset($rows[$index])) {
                    [$rows[$index - 1], $rows[$index]] = [$rows[$index], $rows[$index - 1]];
                }
            } else {
                $row = [];
                foreach (['question_ar', 'question_en', 'answer_ar', 'answer_en'] as $field) {
                    $v = trim((string) ($this->request->post($field) ?? ''));
                    if ($v === ''
                        || mb_strlen($v) > (str_starts_with($field, 'question') ? 300 : 2000)) {
                        throw new \DomainException('أكمل السؤال والإجابة باللغتين.');
                    }
                    $row[] = $v;
                }
                if ($index < 0) {
                    if (count($rows) >= 30) {
                        throw new \DomainException('الحد الأقصى 30 سؤالًا.');
                    }
                    $rows[] = $row;
                } elseif (isset($rows[$index])) {
                    $rows[$index] = $row;
                } else {
                    throw new \DomainException('السؤال غير موجود.');
                }
            }
            $json = json_encode(array_values($rows), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (strlen($json) > 60000) {
                throw new \DomainException('محتوى الأسئلة طويل جدًا؛ قلّل عدد الأسئلة أو طول الإجابات.');
            }
            $this->connection->beginTransaction();
            $this->connection->table('site_content')
                ->upsert([
                    'content_key' => 'home_faq',
                    'content_value' => $json,
                ], ['content_key'], [
                    'content_value',
                ]);
            $this->adminToolsService->adminAudit('faq', (string) $index, $op);
            $this->connection->commit();
            $this->siteContextService->flash('تم حفظ الأسئلة الشائعة.');
        } catch (\DomainException $e) {
            $this->siteContextService->flash($e->getMessage());
        }
        $this->travelBookingService->redirect('/admin/faq');
    }
}
