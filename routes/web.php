<?php

use App\Http\Controllers\Site\AccountController;
use App\Http\Controllers\Site\AuthenticationController;
use App\Http\Controllers\Site\BookingController;
use App\Http\Controllers\Site\DocumentController;
use App\Http\Controllers\Site\CustomerInvoiceController;
use App\Http\Controllers\Site\HotelController;
use App\Http\Controllers\Site\PasswordController;
use App\Http\Controllers\Site\PaymentController;
use App\Http\Controllers\Site\SearchController;
use App\Http\Controllers\Site\SiteController;
use App\Http\Controllers\Site\SupportController;
use Illuminate\Support\Facades\Route;

Route::match(['GET', 'POST'], '/flight-results', [SearchController::class, 'flightResults'])
    ->name('site.flight_results');

Route::match(['GET', 'POST'], '/flight-panels', [SearchController::class, 'flightPanels'])
    ->name('site.flight_panels');

Route::match(['GET', 'POST'], '/flight-select', [SearchController::class, 'flightSelect'])
    ->name('site.flight_select');

Route::match(['GET', 'POST'], '/search', [SearchController::class, 'search'])
    ->name('site.search');

Route::match(['GET', 'POST'], '/offer', [SearchController::class, 'offer'])
    ->name('site.offer');

Route::match(['GET', 'POST'], '/', [SiteController::class, 'home'])
    ->name('site.home');

Route::match(['GET', 'POST'], '/guide', [SiteController::class, 'guide'])
    ->name('site.guide');

Route::match(['GET', 'POST'], '/missing', [SiteController::class, 'missing'])
    ->name('site.missing');

Route::match(['GET', 'POST'], '/cancel-booking', [BookingController::class, 'cancelBooking'])
    ->name('site.cancel_booking');

Route::match(['GET', 'POST'], '/checkout', [BookingController::class, 'checkout'])
    ->name('site.checkout');


Route::match(['GET', 'POST'], '/create', [BookingController::class, 'create'])
    ->name('site.create');

Route::match(['GET', 'POST'], '/booking-change', [BookingController::class, 'bookingChange'])
    ->name('site.booking_change');

Route::match(['GET', 'POST'], '/discount', [BookingController::class, 'discount'])
    ->name('site.discount');

Route::match(['GET', 'POST'], '/seats', [BookingController::class, 'seats'])
    ->name('site.seats');

Route::get('/services', [BookingController::class, 'services'])
    ->name('site.services');

Route::post('/booking-service/request', [BookingController::class, 'requestBookingService'])
    ->name('site.booking_service_request');

Route::post('/booking-service/accept', [BookingController::class, 'acceptBookingService'])
    ->name('site.booking_service_accept');

Route::post('/booking-service/withdraw', [BookingController::class, 'withdrawBookingService'])
    ->name('site.booking_service_withdraw');

Route::match(['GET', 'POST'], '/payment', [PaymentController::class, 'payment'])
    ->name('site.payment');

Route::match(['GET', 'POST'], '/pay', [PaymentController::class, 'pay'])
    ->name('site.pay');

Route::post('/payment/intent', [PaymentController::class, 'createIntent'])
    ->name('site.payment.intent');

Route::post('/payment/record', [PaymentController::class, 'recordPayment'])
    ->name('site.payment.record');

Route::get('/payment/return', [PaymentController::class, 'paymentReturn'])
    ->name('site.payment.return');

Route::post('/webhooks/moyasar', [PaymentController::class, 'moyasarWebhook'])
    ->name('site.webhooks.moyasar');

Route::post('/payment/installment/{provider}', [PaymentController::class, 'startInstallment'])
    ->where('provider', 'tabby|tamara')->name('site.payment.installment.start');

Route::get('/payment/installment-return/{provider}', [PaymentController::class, 'installmentReturn'])
    ->where('provider', 'tabby|tamara')->name('site.payment.installment.return');

Route::post('/webhooks/tabby', [PaymentController::class, 'tabbyWebhook'])
    ->name('site.webhooks.tabby');

Route::post('/webhooks/tamara', [PaymentController::class, 'tamaraWebhook'])
    ->name('site.webhooks.tamara');

Route::match(['GET', 'POST'], '/confirmation', [DocumentController::class, 'confirmation'])
    ->name('site.confirmation');

Route::match(['GET', 'POST'], '/travel-document', [DocumentController::class, 'travelDocument'])
    ->name('site.travel_document');

Route::get('/invoice/{slug}', [CustomerInvoiceController::class, 'show'])
    ->where('slug', '[a-f0-9]{48}')
    ->name('site.invoice.verify');

Route::get('/invoice-qr/{slug}', [CustomerInvoiceController::class, 'qr'])
    ->where('slug', '[a-f0-9]{48}')
    ->name('site.invoice.qr');

Route::match(['GET', 'POST'], '/my', [AccountController::class, 'my'])
    ->name('site.my');

Route::match(['GET', 'POST'], '/account', [AccountController::class, 'account'])
    ->name('site.account');

Route::match(['GET', 'POST'], '/favorite-state', [AccountController::class, 'favoriteState'])
    ->name('site.favorite_state');

Route::match(['GET', 'POST'], '/traveler-data', [AccountController::class, 'travelerData'])
    ->name('site.traveler_data');

Route::match(['GET', 'POST'], '/profile-settings', [AccountController::class, 'profileSettings'])
    ->name('site.profile_settings');

Route::match(['GET', 'POST'], '/travelers', [AccountController::class, 'travelers'])
    ->name('site.travelers');

Route::post('/travelers/delete', [AccountController::class, 'deleteTraveler'])
    ->name('site.traveler_delete');

Route::match(['GET', 'POST'], '/favorites', [AccountController::class, 'favorites'])
    ->name('site.favorites');

Route::match(['GET', 'POST'], '/alerts', [AccountController::class, 'alerts'])
    ->name('site.alerts');

Route::post('/alerts/delete', [AccountController::class, 'deleteAlert'])
    ->name('site.alert_delete');

Route::match(['GET', 'POST'], '/notifications', [AccountController::class, 'notifications'])
    ->name('site.notifications');

Route::match(['GET', 'POST'], '/loyalty', [AccountController::class, 'loyalty'])
    ->name('site.loyalty');

Route::match(['GET', 'POST'], '/login', [AuthenticationController::class, 'login'])
    ->name('site.login');

Route::match(['GET', 'POST'], '/register', [AuthenticationController::class, 'register'])
    ->name('site.register');

Route::match(['GET', 'POST'], '/signup', [AuthenticationController::class, 'signup'])
    ->name('site.signup');

Route::match(['GET', 'POST'], '/authenticate', [AuthenticationController::class, 'authenticate'])
    ->name('site.authenticate');

Route::match(['GET', 'POST'], '/logout', [AuthenticationController::class, 'logout'])
    ->name('site.logout');

Route::match(['GET', 'POST'], '/support', [SupportController::class, 'support'])
    ->name('site.support');

Route::match(['GET', 'POST'], '/mixed-hotel', [HotelController::class, 'mixedHotel'])
    ->name('site.mixed_hotel');

Route::match(['GET', 'POST'], '/hotel-review', [HotelController::class, 'hotelReview'])
    ->name('site.hotel_review');

Route::match(['GET', 'POST'], '/forgot', [PasswordController::class, 'forgot'])
    ->name('site.forgot');

Route::match(['GET', 'POST'], '/send-reset', [PasswordController::class, 'sendReset'])
    ->name('site.send_reset');

Route::match(['GET', 'POST'], '/resend-reset', [PasswordController::class, 'resendReset'])
    ->name('site.resend_reset');

Route::match(['GET', 'POST'], '/reset-code', [PasswordController::class, 'resetCode'])
    ->name('site.reset_code');

Route::match(['GET', 'POST'], '/verify-reset', [PasswordController::class, 'verifyReset'])
    ->name('site.verify_reset');

Route::match(['GET', 'POST'], '/new-password', [PasswordController::class, 'newPassword'])
    ->name('site.new_password');

Route::match(['GET', 'POST'], '/save-reset', [PasswordController::class, 'saveReset'])
    ->name('site.save_reset');
