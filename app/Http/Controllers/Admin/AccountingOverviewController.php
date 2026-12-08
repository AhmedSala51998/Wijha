<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AccountingPostService;
use App\Services\AdminPageService;
use Illuminate\Http\Response;

final class AccountingOverviewController extends Controller
{
    public function __construct(
        private readonly AdminPageService $pages,
    ) {}

    public function accounting(AccountingPostService $section): Response
    {
        return $this->pages->show('accounting', fn () => $section->accountingRender());
    }
}
