<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\AccountExtrasService;
use App\Services\CustomerAccountService;
use App\Services\FavoriteSyncService;
use Illuminate\Http\Response;

final class AccountController extends Controller
{
    public function my(CustomerAccountService $service): Response
    {
        return $service->showMy();
    }

    public function account(CustomerAccountService $service): Response
    {
        return $service->showAccount();
    }

    public function favoriteState(FavoriteSyncService $service): Response
    {
        return $service->favoriteState();
    }

    public function travelerData(AccountExtrasService $service): Response
    {
        return $service->travelerData();
    }

    public function profileSettings(AccountExtrasService $service): Response
    {
        return $service->profileSettings();
    }

    public function travelers(AccountExtrasService $service): Response
    {
        return $service->travelers();
    }

    public function favorites(AccountExtrasService $service): Response
    {
        return $service->favorites();
    }

    public function alerts(AccountExtrasService $service): Response
    {
        return $service->alerts();
    }

    public function deleteTraveler(AccountExtrasService $service): Response
    {
        return $service->deleteTraveler();
    }

    public function deleteAlert(AccountExtrasService $service): Response
    {
        return $service->deleteAlert();
    }

    public function notifications(AccountExtrasService $service): Response
    {
        return $service->notifications();
    }

    public function loyalty(AccountExtrasService $service): Response
    {
        return $service->loyalty();
    }
}
