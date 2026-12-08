<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\BookingPaymentService;
use App\Services\MoyasarPaymentService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class PaymentController extends Controller
{
    public function payment(BookingPaymentService $service): Response
    {
        return $service->showPayment();
    }

    public function pay(BookingPaymentService $service): Response
    {
        return $service->showPay();
    }

    public function createIntent(MoyasarPaymentService $service): JsonResponse
    {
        return $service->createIntent();
    }

    public function recordPayment(MoyasarPaymentService $service): JsonResponse
    {
        return $service->recordPayment();
    }

    public function paymentReturn(MoyasarPaymentService $service): Response
    {
        return $service->returnFromMoyasar();
    }

    public function moyasarWebhook(MoyasarPaymentService $service): Response
    {
        return $service->webhook();
    }
}
