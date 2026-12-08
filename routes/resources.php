<?php

use App\Http\Controllers\Site\ResourceController;
use Illuminate\Support\Facades\Route;

Route::get('/hotel-cities', [ResourceController::class, 'cities'])
    ->name('resource.cities');

Route::get('/hotel-location', [ResourceController::class, 'location'])
    ->name('resource.location');

Route::get('/hero-image', [ResourceController::class, 'image'])
    ->name('resource.image');
