<?php

use App\Http\Controllers\Admin\AccountingController;
use App\Http\Controllers\Admin\AccountingOverviewController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HotelController;
use App\Http\Controllers\Admin\PaymentMethodsController;
use App\Http\Controllers\Admin\RolesController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\StaffController;
use Illuminate\Support\Facades\Route;

Route::get('/admin/dashboard', [DashboardController::class, 'dashboard'])
    ->name('admin.dashboard');

Route::get('/admin/accounting', [AccountingOverviewController::class, 'accounting'])
    ->name('admin.accounting');

Route::get('/admin/accounting/attachments/{publicId}', [AccountingController::class, 'attachment'])
    ->whereUuid('publicId')
    ->name('admin.accounting.attachment');

Route::get('/admin/bookings', [BookingController::class, 'bookings'])
    ->name('admin.bookings');

Route::get('/admin/hotels', [HotelController::class, 'hotels'])
    ->name('admin.hotels');

Route::get('/admin/payments', [PaymentMethodsController::class, 'index'])
    ->name('admin.payments');

Route::get('/admin/roles', [RolesController::class, 'index'])
    ->name('admin.roles');

Route::get('/admin/statistics', [DashboardController::class, 'statistics'])
    ->name('admin.statistics');

Route::get('/admin/services', [ServiceController::class, 'services'])
    ->name('admin.services');

Route::get('/admin/users', [StaffController::class, 'users'])
    ->name('admin.users');

Route::get('/admin/airlines', [CatalogController::class, 'airlines'])
    ->name('admin.airlines');

Route::get('/admin/staff', [StaffController::class, 'staff'])
    ->name('admin.staff');

Route::get('/admin/audit', [DashboardController::class, 'audit'])
    ->name('admin.audit');

Route::get('/admin/slides', [ContentController::class, 'slides'])
    ->name('admin.slides');

Route::get('/admin/content', [ContentController::class, 'content'])
    ->name('admin.content');

Route::get('/admin/faq', [ContentController::class, 'faq'])
    ->name('admin.faq');

Route::get('/admin/calendar', [CatalogController::class, 'calendar'])
    ->name('admin.calendar');

Route::get('/admin/offers', [CatalogController::class, 'offers'])
    ->name('admin.offers');

Route::get('/admin/pricing', [CatalogController::class, 'pricing'])
    ->name('admin.pricing');

Route::get('/admin/reports', [DashboardController::class, 'reports'])
    ->name('admin.reports');

Route::get('/admin/other', [DashboardController::class, 'other'])
    ->name('admin.other');

Route::post('/admin/actions/session', [DashboardController::class, 'session'])
    ->name('portal.session');

Route::post('/admin/actions/staff', [StaffController::class, 'saveStaff'])
    ->name('admin.action.staff');

Route::post('/admin/actions/payment-method', [PaymentMethodsController::class, 'save'])
    ->name('admin.action.payment_method');

Route::post('/admin/actions/role/create', [RolesController::class, 'createRole'])
    ->name('admin.action.role_create');

Route::post('/admin/actions/role/update', [RolesController::class, 'updateRole'])
    ->name('admin.action.role_update');

Route::post('/admin/actions/role/delete', [RolesController::class, 'deleteRole'])
    ->name('admin.action.role_delete');

Route::post('/admin/actions/role/assign', [RolesController::class, 'assignRole'])
    ->name('admin.action.role_assign');

Route::post('/admin/actions/airline', [CatalogController::class, 'saveAirline'])
    ->name('admin.action.airline');

Route::post('/admin/actions/schedule', [CatalogController::class, 'saveSchedule'])
    ->name('admin.action.schedule');

Route::post('/admin/actions/content', [ContentController::class, 'saveContent'])
    ->name('admin.action.content');

Route::post('/admin/actions/offer', [CatalogController::class, 'saveOffer'])
    ->name('admin.action.offer');

Route::post('/admin/actions/booking', [BookingController::class, 'saveBooking'])
    ->name('admin.action.booking');

Route::post('/admin/actions/faq', [ContentController::class, 'saveFaq'])
    ->name('admin.action.faq');

Route::post('/admin/actions/hotel', [HotelController::class, 'saveHotel'])
    ->name('admin.action.hotel');

Route::post('/admin/actions/pricing', [CatalogController::class, 'savePricing'])
    ->name('admin.action.pricing');

Route::post('/admin/actions/slide', [ContentController::class, 'saveSlide'])
    ->name('admin.action.slide');

Route::post('/admin/actions/service-support-reply', [ServiceController::class, 'saveSupportReply'])
    ->name('admin.action.service_support_reply');

Route::post('/admin/actions/booking-service-decision', [ServiceController::class, 'decideBookingService'])
    ->name('admin.action.booking_service_decision');

Route::post('/admin/actions/service-pricing-settings', [ServiceController::class, 'savePricingSettings'])
    ->name('admin.action.service_pricing_settings');

Route::post('/admin/actions/service-currency', [ServiceController::class, 'saveCurrency'])
    ->name('admin.action.service_currency');

Route::post('/admin/actions/service-promo', [ServiceController::class, 'savePromo'])
    ->name('admin.action.service_promo');

Route::post('/admin/actions/hotel-review-moderation', [ServiceController::class, 'moderateReview'])
    ->name('admin.action.hotel_review_moderation');

Route::post('/admin/actions/notification-retry', [ServiceController::class, 'retryNotification'])
    ->name('admin.action.notification_retry');

Route::post('/admin/actions/accounting-account', [AccountingController::class, 'account'])
    ->name('admin.action.accounting_account');

Route::post('/admin/actions/accounting-account-update', [AccountingController::class, 'accountUpdate'])
    ->name('admin.action.accounting_account_update');

Route::post('/admin/actions/accounting-bankrec-adjust', [AccountingController::class, 'bankrecAdjust'])
    ->name('admin.action.accounting_bankrec_adjust');

Route::post('/admin/actions/accounting-bankrec-complete', [AccountingController::class, 'bankrecComplete'])
    ->name('admin.action.accounting_bankrec_complete');

Route::post('/admin/actions/accounting-bankrec-create', [AccountingController::class, 'bankrecCreate'])
    ->name('admin.action.accounting_bankrec_create');

Route::post('/admin/actions/accounting-bankrec-delete-line', [AccountingController::class, 'bankrecDeleteLine'])
    ->name('admin.action.accounting_bankrec_delete_line');

Route::post('/admin/actions/accounting-bankrec-import', [AccountingController::class, 'bankrecImport'])
    ->name('admin.action.accounting_bankrec_import');

Route::post('/admin/actions/accounting-bankrec-line', [AccountingController::class, 'bankrecLine'])
    ->name('admin.action.accounting_bankrec_line');

Route::post('/admin/actions/accounting-bankrec-match', [AccountingController::class, 'bankrecMatch'])
    ->name('admin.action.accounting_bankrec_match');

Route::post('/admin/actions/accounting-bankrec-preview', [AccountingController::class, 'bankrecPreview'])
    ->name('admin.action.accounting_bankrec_preview');

Route::post('/admin/actions/accounting-bankrec-reopen', [AccountingController::class, 'bankrecReopen'])
    ->name('admin.action.accounting_bankrec_reopen');

Route::post('/admin/actions/accounting-bankrec-unmatch', [AccountingController::class, 'bankrecUnmatch'])
    ->name('admin.action.accounting_bankrec_unmatch');

Route::post('/admin/actions/accounting-bankrec-update', [AccountingController::class, 'bankrecUpdate'])
    ->name('admin.action.accounting_bankrec_update');

Route::post('/admin/actions/accounting-commission-rule', [AccountingController::class, 'commissionRule'])
    ->name('admin.action.accounting_commission_rule');

Route::post('/admin/actions/accounting-commission-rule-inline', [AccountingController::class,
    'commissionRuleInline'])
    ->name('admin.action.accounting_commission_rule_inline');

Route::post('/admin/actions/accounting-completion-asset', [AccountingController::class, 'completionAsset'])
    ->name('admin.action.accounting_completion_asset');

Route::post('/admin/actions/accounting-completion-asset-operation', [AccountingController::class,
    'completionAssetOperation'])
    ->name('admin.action.accounting_completion_asset_operation');

Route::post('/admin/actions/accounting-completion-depreciate', [AccountingController::class,
    'completionDepreciate'])
    ->name('admin.action.accounting_completion_depreciate');

Route::post('/admin/actions/accounting-completion-employee', [AccountingController::class,
    'completionEmployee'])
    ->name('admin.action.accounting_completion_employee');

Route::post('/admin/actions/accounting-completion-fx-revalue', [AccountingController::class,
    'completionFxRevalue'])
    ->name('admin.action.accounting_completion_fx_revalue');

Route::post('/admin/actions/accounting-completion-opening-balance', [AccountingController::class,
    'completionOpeningBalance'])
    ->name('admin.action.accounting_completion_opening_balance');

Route::post('/admin/actions/accounting-completion-payroll', [AccountingController::class, 'completionPayroll'])
    ->name('admin.action.accounting_completion_payroll');

Route::post('/admin/actions/accounting-completion-payroll-payment', [AccountingController::class,
    'completionPayrollPayment'])
    ->name('admin.action.accounting_completion_payroll_payment');

Route::post('/admin/actions/accounting-control-adjustment', [AccountingController::class, 'controlAdjustment'])
    ->name('admin.action.accounting_control_adjustment');

Route::post('/admin/actions/accounting-control-bank-line', [AccountingController::class, 'controlBankLine'])
    ->name('admin.action.accounting_control_bank_line');

Route::post('/admin/actions/accounting-control-bank-match', [AccountingController::class, 'controlBankMatch'])
    ->name('admin.action.accounting_control_bank_match');

Route::post('/admin/actions/accounting-control-cost-center', [AccountingController::class, 'controlCostCenter'])
    ->name('admin.action.accounting_control_cost_center');

Route::post('/admin/actions/accounting-control-currency', [AccountingController::class, 'controlCurrency'])
    ->name('admin.action.accounting_control_currency');

Route::post('/admin/actions/accounting-control-period', [AccountingController::class, 'controlPeriod'])
    ->name('admin.action.accounting_control_period');

Route::post('/admin/actions/accounting-control-reopen', [AccountingController::class, 'controlReopen'])
    ->name('admin.action.accounting_control_reopen');

Route::post('/admin/actions/accounting-control-reverse', [AccountingController::class, 'controlReverse'])
    ->name('admin.action.accounting_control_reverse');

Route::post('/admin/actions/accounting-control-settlement', [AccountingController::class, 'controlSettlement'])
    ->name('admin.action.accounting_control_settlement');

Route::post('/admin/actions/accounting-expense', [AccountingController::class, 'expense'])
    ->name('admin.action.accounting_expense');

Route::post('/admin/actions/accounting-invoice', [AccountingController::class, 'invoice'])
    ->name('admin.action.accounting_invoice');

Route::post('/admin/actions/accounting-journal', [AccountingController::class, 'journal'])
    ->name('admin.action.accounting_journal');

Route::post('/admin/actions/accounting-payment', [AccountingController::class, 'payment'])
    ->name('admin.action.accounting_payment');

Route::post('/admin/actions/accounting-receipt', [AccountingController::class, 'receipt'])
    ->name('admin.action.accounting_receipt');

Route::post('/admin/actions/accounting-settings', [AccountingController::class, 'settings'])
    ->name('admin.action.accounting_settings');
