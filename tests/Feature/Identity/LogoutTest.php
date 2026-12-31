<?php

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\Accounts;
use Tests\Support\Browse;
use Tests\Support\Cart;
use Tests\Support\Catalog;
use Tests\Support\Deactivation;
use Tests\Support\Incoming;
use Tests\Support\Notices;
use Tests\Support\Reviews;
use Tests\Support\StrictCsrf;

/* Story 16 over HTTP: end the session of the current browser. Sessions are stored in the database, as in production. */
uses(RefreshDatabase::class);

beforeEach(function () {
    config(['session.driver' => 'database']);
    $this->storeUser = Accounts::member('owner@alnoor.test', 'store');
});

/** The log out request of the browser that holds this session cookie. */
function logOut(?string $session, array $body = []): TestResponse
{
    Accounts::forgetRequest();
    app()->forgetInstance('auth.driver'); // the session row stores the user of this guard; a new process builds it again
    $browser = test()->withCredentials();
    if ($session !== null) {
        $browser = $browser->withCookie(config('session.cookie'), $session);
    }

    return $browser->deleteJson('/api/sessions/current', $body, Accounts::SPA);
}

/** Everything a log out could write, and who is logged in. */
function loggedIn(): array
{
    return [
        DB::table('sessions')->whereNotNull('user_id')->orderBy('id')->pluck('user_id', 'id')->all(),
        DB::table('audit_log')->count(),
        Notices::snapshot(),
    ];
}

test('ac_16_1', function (string $role) {
    $user = $role === 'admin' ? Accounts::admin() : Accounts::member("{$role}@stocklink.test", $role);
    $browser = Deactivation::browser($user);
    expect(DB::table('sessions')->where('id', $browser)->value('user_id'))->toBe($user);

    $response = logOut($browser)->assertNoContent();

    expect($response->getContent())->toBe('')
        ->and(DB::table('sessions')->where('id', $browser)->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $user)->count())->toBe(0)
        ->and(DB::table('audit_log')->count())->toBe(0)
        ->and(Notices::snapshot())->toBe([]);
})->with(['store', 'supplier', 'admin']);

test('ac_16_2', function () {
    $browser = Deactivation::browser($this->storeUser);
    logOut($browser)->assertNoContent();

    Reviews::get($browser, '/api/me')->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
});

test('ac_16_3', function () {
    [$a, $b] = [Deactivation::browser($this->storeUser), Deactivation::browser($this->storeUser)];

    logOut($a)->assertNoContent();

    Reviews::get($a, '/api/me')->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
    Reviews::get($b, '/api/me')->assertOk();
});

test('ac_16_4', function () {
    [, $supplier] = Browse::supplier('شركة المجد للتوزيع');
    $category = Catalog::category('مواد غذائية', 'Groceries');
    [$rice, $oil] = [Cart::product($supplier, $category, 'Rice'), Cart::product($supplier, $category, 'Oil')];
    $order = Incoming::order($supplier, Cart::storeRow($this->storeUser), [$rice => 1]);
    $browser = Deactivation::browser($this->storeUser);
    Cart::add($browser, $rice, 2)->assertSuccessful();
    Cart::add($browser, $oil, 3)->assertSuccessful();
    $lines = Cart::lines($this->storeUser);
    expect($lines)->toHaveCount(2);

    logOut($browser)->assertNoContent();
    $again = Deactivation::browser($this->storeUser);

    expect(Cart::lines($this->storeUser))->toBe($lines)
        ->and(Incoming::status($order))->toBe('pending');
    Reviews::get($again, '/api/cart')->assertOk();
});

test('ac_16_5', function () {
    $ended = Deactivation::browser($this->storeUser);
    $this->travel(121)->minutes();
    $other = Deactivation::browser(Accounts::member('sales@almajd.test'));
    $before = loggedIn();

    foreach ([null, $ended] as $session) {
        logOut($session)->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
    }

    expect(array_key_exists($other, loggedIn()[0]))->toBeTrue()
        ->and(array_slice(loggedIn(), 1))->toBe(array_slice($before, 1));
});

test('ac_16_6', function () {
    $browser = Deactivation::browser($this->storeUser);
    config(['sanctum.middleware.validate_csrf_token' => StrictCsrf::class]);

    logOut($browser)->assertStatus(419)->assertJsonPath('code', 'CsrfTokenMismatch');

    Reviews::get($browser, '/api/me')->assertOk();
});

test('ac_16_7_the_live_connections_of_the_user_are_closed', function () {
    $browser = Deactivation::browser($this->storeUser);
    $reverb = Notices::reverb();

    logOut($browser)->assertNoContent();

    expect($reverb->paths())->toBe(["POST /apps/live-app/users/{$this->storeUser}/terminate_connections"]);
    Notices::listen($browser, "private-users.{$this->storeUser}")->assertStatus(401);
});

test('ac_16_8', function (Closure $answer) {
    $browser = Deactivation::browser($this->storeUser);
    Notices::reverb([$answer()]);

    logOut($browser)->assertNoContent();

    expect(DB::table('sessions')->where('id', $browser)->exists())->toBeFalse();
    Reviews::get($browser, '/api/me')->assertStatus(401);
})->with([
    'an error' => [fn () => new Response(500, [], 'down')],
    'no answer' => [fn () => new ConnectException('refused', new Request('POST', '/'))],
]);

test('sec_16_a_named_user_is_ignored', function () {
    $supplierUser = Accounts::member('sales@almajd.test');
    $supplier = Deactivation::browser($supplierUser);
    $browser = Deactivation::browser($this->storeUser);

    logOut($browser, ['user_id' => $supplierUser, 'session' => $supplier, 'id' => $supplier])->assertNoContent();

    Reviews::get($supplier, '/api/me')->assertOk();
    Reviews::get($browser, '/api/me')->assertStatus(401);
});

test('sec_16_the_route_allows_60_requests_a_minute', function () {
    $browser = Deactivation::browser($this->storeUser);
    foreach (range(1, 60) as $i) {
        Reviews::get($browser, '/api/me')->assertOk();
    }

    logOut($browser)->assertStatus(429)->assertJsonPath('code', 'RateLimited')->assertHeader('Retry-After');
});
