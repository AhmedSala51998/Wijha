<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\CustomerAuthenticationService;
use Illuminate\Http\Response;

final class AuthenticationController extends Controller
{
    public function __construct(private readonly Response $response) {}

    public function login(CustomerAuthenticationService $service): Response
    {
        return $service->showLogin();
    }

    public function register(CustomerAuthenticationService $service): Response
    {
        return $service->showRegister();
    }

    public function signup(CustomerAuthenticationService $service): Response
    {
        $service->showSignup();

        return $this->response;
    }

    public function authenticate(CustomerAuthenticationService $service): Response
    {
        $service->showAuthenticate();

        return $this->response;
    }

    public function logout(CustomerAuthenticationService $service): Response
    {
        $service->showLogout();

        return $this->response;
    }
}
