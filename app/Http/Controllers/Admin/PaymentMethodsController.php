<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminPageService;
use App\Services\AdminPaymentMethodsService;
use App\Services\AdminToolsService;
use App\Services\SiteContextService;
use App\Services\TravelBookingService;
use Illuminate\Http\Response;

final class PaymentMethodsController extends Controller
{
    public function index(AdminPageService $pages, AdminPaymentMethodsService $methods): Response
    {
        return $pages->show('payments', fn () => $methods->render());
    }

    public function save(
        AdminPaymentMethodsService $methods,
        AdminToolsService $access,
        TravelBookingService $travel,
        SiteContextService $context,
        Response $response,
    ): Response {
        $access->adminRequire('payment_methods.manage');
        $methods->save();
        $travel->redirect($context->url('/admin/payments', ['lang' => $context->currentLanguage()]));

        return $response;
    }
}
