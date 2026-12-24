<?php

use App\Domain\Identity\Ports\PasswordVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(now()->setTime(10, 0));
});

/** Counts password checks while still checking for real. */
function countPasswordChecks(): object
{
    $spy = new class(app(PasswordVerifier::class)) implements PasswordVerifier
    {
        public int $calls = 0;

        public function __construct(private PasswordVerifier $inner) {}

        public function verify(string $plain, ?string $hash): bool
        {
            $this->calls++;

            return $this->inner->verify($plain, $hash);
        }
    };
    app()->instance(PasswordVerifier::class, $spy);

    return $spy;
}

function failTimes(string $email, int $times): void
{
    for ($i = 0; $i < $times; $i++) {
        Accounts::login($email, Accounts::wrong());
    }
}

test('ac_1_1', function () {
    Accounts::member('sales@almajd.test');
    $before = Accounts::sessionId(test()->get('/sanctum/csrf-cookie', Accounts::SPA));

    $response = Accounts::login('sales@almajd.test', cookies: [config('session.cookie') => $before]);

    $response->assertOk()
        ->assertJsonPath('role', 'supplier')
        ->assertJsonPath('name', 'Member sales@almajd.test')
        ->assertJsonMissingPath('token');
    $cookie = $response->getCookie(config('session.cookie'));
    expect($before)->not->toBeNull()
        ->and($cookie->getValue())->not->toBe($before)
        ->and($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->isSecure())->toBeTrue()
        ->and($cookie->getSameSite())->toBe('lax');
    expect(Accounts::getAs($cookie->getValue(), '/api/me')->assertOk()->json('role'))->toBe('supplier');
});

test('ac_1_2', function () {
    Accounts::member('sales@almajd.test');
    $checks = countPasswordChecks();

    $known = Accounts::login('sales@almajd.test', Accounts::wrong());
    $afterKnown = $checks->calls;
    $unknown = Accounts::login('nobody@almajd.test', Accounts::wrong());

    $known->assertStatus(401)->assertJsonPath('code', 'InvalidCredentials');
    expect($unknown->status())->toBe($known->status())
        ->and($unknown->json())->toBe($known->json())
        ->and($afterKnown)->toBe(1)
        ->and($checks->calls)->toBe(2);
    test()->assertGuest();
});

test('ac_1_3', function (string $email) {
    Accounts::member('sales@almajd.test');
    failTimes($email, 4);

    $fifth = Accounts::login($email, Accounts::wrong());
    $this->travelTo(now()->addMinutes(15)->subSecond());
    $rightPassword = Accounts::login($email);

    $fifth->assertStatus(423)->assertJsonPath('code', 'AccountLocked');
    $rightPassword->assertStatus(423)->assertJsonPath('code', 'AccountLocked');
    test()->assertGuest();
})->with(['with an account' => 'sales@almajd.test', 'without one' => 'nobody@almajd.test']);

test('ac_1_4', function () {
    Accounts::member('sales@almajd.test');
    failTimes('sales@almajd.test', 3);

    Accounts::login('sales@almajd.test')->assertOk();

    expect(Accounts::failedCount('sales@almajd.test'))->toBe(0);
});

test('ac_1_5', function (string $approval) {
    Accounts::member('owner@alnoor.test', 'store', $approval);

    Accounts::login('owner@alnoor.test')->assertStatus(403)->assertJsonPath('code', 'NotApproved');

    test()->assertGuest();
})->with(['pending', 'rejected']);

test('ac_1_6', function () {
    Accounts::member('owner@alnoor.test', 'store', status: 'suspended');

    Accounts::login('owner@alnoor.test')->assertStatus(403)->assertJsonPath('code', 'AccountSuspended');

    test()->assertGuest();
});

test('ac_1_7', function () {
    Accounts::member('sales@almajd.test');
    failTimes('sales@almajd.test', 5);

    $this->travelTo(now()->addMinutes(15));

    Accounts::login('sales@almajd.test')->assertOk();
    expect(Accounts::failedCount('sales@almajd.test'))->toBe(0);
});

test('ac_1_8', function () {
    Accounts::member('sales@almajd.test');
    failTimes('sales@almajd.test', 5);
    $start = now();

    $this->travelTo($start->copy()->addMinutes(5));
    Accounts::login('sales@almajd.test', Accounts::wrong())->assertStatus(423);
    $this->travelTo($start->copy()->addMinutes(10));
    Accounts::login('sales@almajd.test', Accounts::wrong())->assertStatus(423);

    $this->travelTo($start->copy()->addMinutes(15));
    Accounts::login('sales@almajd.test')->assertOk();
});

test('ac_1_9', function () {
    Accounts::member('sales@almajd.test');
    failTimes('sales@almajd.test', 5);

    $this->travelTo(now()->addMinutes(15));

    Accounts::login('sales@almajd.test', Accounts::wrong())->assertStatus(401)->assertJsonPath('code', 'InvalidCredentials');
    expect(Accounts::failedCount('sales@almajd.test'))->toBe(1);
});

test('ac_1_11', function () {
    Accounts::member('supplier@x.com');

    Accounts::login(' Supplier@X.com ')->assertOk()->assertJsonPath('role', 'supplier');
});

test('ac_13_20', function () {
    Accounts::member('owner@alnoor.test', 'store', 'pending', verified: false);

    Accounts::login('owner@alnoor.test')->assertStatus(403)->assertJsonPath('code', 'NotApproved');

    test()->assertGuest();
});

test('sec_1_admin_logs_in', function () {
    Accounts::admin();

    Accounts::login('admin@stocklink.test')->assertOk()->assertJsonPath('role', 'admin');
});

test('sec_1_me_returns_only_role_name_and_business', function () {
    Accounts::member('sales@almajd.test');
    $session = Accounts::sessionId(Accounts::login('sales@almajd.test'));

    $me = Accounts::getAs($session, '/api/me')->assertOk()->json();

    expect($me)->toBe([
        'role' => 'supplier',
        'name' => 'Member sales@almajd.test',
        'business_name' => 'Business of sales@almajd.test',
    ]);
});

test('sec_1_me_without_a_session_is_unauthenticated', function () {
    test()->getJson('/api/me', Accounts::SPA)->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
});

test('sec_1_blank_fields_are_validation_errors', function () {
    test()->postJson('/api/sessions', ['email' => ' ', 'password' => ''], Accounts::SPA)
        ->assertStatus(422)
        ->assertJsonPath('code', 'ValidationFailed')
        ->assertJsonStructure(['details' => ['errors' => ['email', 'password']]]);

    expect(DB::table('login_attempts')->count())->toBe(0);
});
