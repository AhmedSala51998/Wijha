<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\CustomerTaxInvoiceService;
use Illuminate\Http\Response;

final class CustomerInvoiceController extends Controller
{
    public function show(string $slug, CustomerTaxInvoiceService $invoices): Response
    {
        return $invoices->show($slug);
    }

    public function qr(string $slug, CustomerTaxInvoiceService $invoices): Response
    {
        return $invoices->qr($slug);
    }
}
