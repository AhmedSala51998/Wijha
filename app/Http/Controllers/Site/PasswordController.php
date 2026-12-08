<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\PasswordRecoveryService;
use Illuminate\Http\Response;

final class PasswordController extends Controller
{
    public function __construct(private readonly Response $response) {}

    public function forgot(PasswordRecoveryService $service): Response
    {
        $service->forgot();

        return $this->response;
    }

    public function sendReset(PasswordRecoveryService $service): Response
    {
        $service->sendReset();

        return $this->response;
    }

    public function resendReset(PasswordRecoveryService $service): Response
    {
        $service->resendReset();

        return $this->response;
    }

    public function resetCode(PasswordRecoveryService $service): Response
    {
        $service->resetCode();

        return $this->response;
    }

    public function verifyReset(PasswordRecoveryService $service): Response
    {
        $service->verifyReset();

        return $this->response;
    }

    public function newPassword(PasswordRecoveryService $service): Response
    {
        $service->newPassword();

        return $this->response;
    }

    public function saveReset(PasswordRecoveryService $service): Response
    {
        $service->saveReset();

        return $this->response;
    }
}
