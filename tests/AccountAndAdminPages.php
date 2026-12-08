<?php

// Run from the project with APP_ENV=testing and a migrated MySQL test database.
use App\Models\AdminStaff;
use App\Models\Customer;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing')) {
    throw new RuntimeException('Select a test database and set APP_ENV=testing before running this test.');
}

function expectResult(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

function visitPage(string $uri, string $method = 'GET', array $fields = [], bool $json = false): Symfony\Component\HttpFoundation\Response
{
    $app = app();
    $session = $app->make('session.store');
    $app->forgetScopedInstances();
    $request = Request::create($uri, $method, $fields, [], [], ['HTTP_ACCEPT' => $json ? 'application/json' : 'text/html']);
    $request->setLaravelSession($session);
    $app->instance('request', $request);
    $route = $app['router']->getRoutes()->match($request);
    $request->setRouteResolver(fn () => $route);
    try {
        return $route->run();
    } catch (HttpResponseException $redirect) {
        return $redirect->getResponse();
    }
}

DB::beginTransaction();
try {
    app('session.store')->regenerateToken();
    $root = new AdminStaff();
    $root->id = 0;
    $root->role = 'manager';
    Auth::guard('admin')->setUser($root);
    foreach (['dashboard', 'reports', 'statistics', 'staff', 'audit', 'bookings', 'users', 'calendar', 'airlines', 'content'] as $page) {
        $result = visitPage('/admin/'.$page);
        expectResult($result->isOk() && strlen($result->getContent()) > 100, 'Admin page failed: '.$page);
        if ($page === 'staff') {
            expectResult(str_contains($result->getContent(), 'name="role_id"'), 'Missing employee role selector.');
        }
    }

    expectResult(visitPage('/profile-settings')->isRedirect(), 'Guest must sign in.');
    $password = bin2hex(random_bytes(12));
    $user = Customer::create(['name' => 'Test customer', 'email' => uniqid('review-').'@example.test', 'password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
    Auth::guard('customer')->setUser($user);
    app('session.store')->put('portal.user_id', $user->id);
    $offerId = DB::table('offers')->insertGetId(['kind' => 'flight', 'title' => 'Test flight', 'city_to' => 'Jeddah', 'description' => 'Test', 'image_url' => '', 'price' => 500]);

    foreach (['profile-settings', 'travelers', 'favorites', 'alerts', 'notifications', 'loyalty'] as $page) {
        $result = visitPage('/'.$page);
        expectResult($result->isOk() && str_contains($result->getContent(), 'Test customer'), 'Account page failed: '.$page);
    }

    $csrf = ['csrf' => app('session.store')->token()];
    expectResult(visitPage('/alerts', 'POST')->getStatusCode() === 419, 'Missing CSRF token should be rejected.');
    $result = visitPage('/favorites', 'POST', $csrf + ['id' => $offerId], true);
    expectResult(json_decode($result->getContent(), true)['saved'] === true, 'Favorite was not saved.');
    expectResult(str_contains(visitPage('/favorites')->getContent(), 'Test flight'), 'Favorite was not rendered.');
    $result = visitPage('/favorites', 'POST', $csrf + ['id' => $offerId], true);
    expectResult(json_decode($result->getContent(), true)['saved'] === false, 'Favorite was not removed.');

    $result = visitPage('/alerts', 'POST', $csrf + ['offer_id' => $offerId, 'date' => date('Y-m-d', strtotime('+1 week')), 'target' => 350]);
    expectResult($result->isRedirect() && DB::table('price_alerts')->where('user_id', $user->id)->exists(), 'Price alert was not saved.');
    expectResult(str_contains(visitPage('/alerts')->getContent(), 'Test flight'), 'Price alert was not rendered.');

    config(['wijha.APP_KEY' => bin2hex(random_bytes(32))]);
    $result = visitPage('/travelers', 'POST', $csrf + ['full_name' => 'Test traveler', 'nationality' => 'Saudi', 'birth_date' => '1990-01-01', 'passport' => 'TEST12345', 'passport_expiry' => date('Y-m-d', strtotime('+2 years'))]);
    expectResult($result->isRedirect() && str_contains(visitPage('/travelers')->getContent(), 'Test traveler'), 'Traveler was not saved.');
    $result = visitPage('/profile-settings', 'POST', $csrf + ['name' => 'Updated customer', 'email' => $user->email, 'currency' => 'SAR', 'current_password' => $password]);
    expectResult($result->isRedirect() && $user->fresh()->name === 'Updated customer', 'Profile was not saved.');
    echo "Account and administration checks passed.\n";
} finally {
    DB::rollBack();
}
