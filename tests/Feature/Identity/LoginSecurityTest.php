<?php

use App\Domain\Identity\Ports\PasswordVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Support\Accounts;
use Tests\Support\StrictCsrf;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(now()->setTime(10, 0));
});

/** Every log record written while $work runs, from every channel. */
function logsDuring(Closure $work): array
{
    $records = [];
    Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$records) {
        $records[] = ['message' => $event->message, 'context' => $event->context];
    });
    $work();

    return $records;
}

test('sec_1_role_in_body_ignored', function () {
    $id = Accounts::member('sales@almajd.test');
    Accounts::admin();

    $response = Accounts::login('sales@almajd.test', extra: ['role' => 'admin', 'user_id' => 1]);

    $response->assertOk()->assertJsonPath('role', 'supplier');
    expect(auth()->id())->toBe($id);
});

test('sec_1_login_without_csrf_returns_419', function () {
    config(['sanctum.middleware.validate_csrf_token' => StrictCsrf::class]);
    Accounts::member('sales@almajd.test');

    Accounts::login('sales@almajd.test')->assertStatus(419)->assertJsonPath('code', 'CsrfTokenMismatch');

    test()->assertGuest();
    expect(DB::table('login_attempts')->count())->toBe(0);
});

test('sec_1_auth_log_has_hmac_not_email_or_password', function () {
    Accounts::member('sales@almajd.test');

    $records = logsDuring(fn () => Accounts::login('sales@almajd.test', Accounts::wrong()));

    $login = array_values(array_filter($records, fn ($record) => $record['message'] === 'login.attempt'));
    expect($login)->toHaveCount(1)
        ->and($login[0]['context'])->toBe([
            'code' => 'InvalidCredentials',
            'ip' => '127.0.0.1',
            'email_hmac' => hash_hmac('sha256', 'sales@almajd.test', (string) config('app.key')),
            'at' => now()->toIso8601String(),
        ]);
});

test('sec_1_logs_redact_password', function () {
    Accounts::member('sales@almajd.test');

    $records = logsDuring(function () {
        Accounts::login('sales@almajd.test', Accounts::wrong());
        Accounts::login('sales@almajd.test');
        Accounts::login('nobody@almajd.test', Accounts::wrong());
        test()->postJson('/api/sessions', ['email' => 'not an email', 'password' => Accounts::wrong()], Accounts::SPA);
    });

    $written = json_encode($records, JSON_THROW_ON_ERROR);
    expect($records)->not->toBeEmpty()
        ->and($written)->not->toContain(Accounts::password())
        ->and($written)->not->toContain(Accounts::wrong())
        ->and($written)->not->toContain('sales@almajd.test')
        ->and($written)->not->toContain('nobody@almajd.test');
});

test('sec_1_one_hash_check_per_request', function (bool $hasAccount) {
    $email = 'fresh-'.uniqid().'@almajd.test';
    if ($hasAccount) {
        Accounts::member($email);
    }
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

    Accounts::login($email, Accounts::wrong())->assertStatus(401);

    expect($spy->calls)->toBe(1);
})->with(['with an account' => true, 'without one' => false]);

test('sec_1_ip_rate_limit_returns_429', function () {
    foreach (range(1, 10) as $i) {
        Accounts::login("visitor{$i}@limit.test", Accounts::wrong());
    }
    $attempts = DB::table('login_attempts')->count();

    $response = Accounts::login('eleventh@limit.test', Accounts::wrong());

    $response->assertStatus(429)->assertJsonPath('code', 'RateLimited')->assertHeader('Retry-After');
    expect(DB::table('login_attempts')->count())->toBe($attempts);

    $this->travel(61)->seconds();
    expect(Accounts::login('later@limit.test', Accounts::wrong())->status())->toBe(401);
});

test('sec_1_idle_session_expires', function () {
    Accounts::member('sales@almajd.test');
    $session = Accounts::sessionId(Accounts::login('sales@almajd.test'));

    $this->travel(119)->minutes();
    Accounts::getAs($session, '/api/me')->assertOk();

    $this->travel(121)->minutes();
    Accounts::getAs($session, '/api/me')->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
});

test('sec_1_suspended_session_is_logged_out', function () {
    $id = Accounts::member('sales@almajd.test');
    $session = Accounts::sessionId(Accounts::login('sales@almajd.test'));

    DB::table('users')->where('id', $id)->update(['status' => 'suspended']);
    Accounts::getAs($session, '/api/me')->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');

    DB::table('users')->where('id', $id)->update(['status' => 'active']);
    Accounts::getAs($session, '/api/me')->assertStatus(401);
});

test('sec_1_session_cookie_is_secure_by_default', function () {
    expect(config('session.secure'))->toBeTrue()
        ->and(config('session.http_only'))->toBeTrue()
        ->and(config('session.same_site'))->toBe('lax')
        ->and(config('session.lifetime'))->toBe(120)
        ->and(config('session.expire_on_close'))->toBeFalse();
});
