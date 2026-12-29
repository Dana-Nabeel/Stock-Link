<?php

use App\Domain\Identity\Ports\AdminNotifier;
use App\Domain\Notifications\Ports\LiveConnections;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\Support\Accounts;
use Tests\Support\Browse;
use Tests\Support\Cart;
use Tests\Support\Catalog;
use Tests\Support\Incoming;
use Tests\Support\Notices;
use Tests\Support\Orders;
use Tests\Support\Reviews;
use Tests\Support\StrictCsrf;

uses(RefreshDatabase::class);

/* Story 9 threat model (docs/lifecycle/threat-model/story-9.md) and the limits of spec 4.1. */
beforeEach(function () {
    $this->travelTo('2026-12-28 10:00:00');
    $this->storeUser = Accounts::member('owner@alnoor.test', 'store');
    $this->store = Cart::storeRow($this->storeUser);
    [$this->supplierUser, $this->supplier] = Browse::supplier('شركة المجد للتوزيع');
    $this->session = Orders::session($this->storeUser);
    $this->supplierSession = Orders::session($this->supplierUser);
    $this->rice = Cart::product($this->supplier, Catalog::category('مواد غذائية', 'Groceries'), 'Rice');
    $this->order = fn () => Incoming::order($this->supplier, $this->store, [$this->rice => 4]);
    $this->loggedErrors = function (): ArrayObject {
        $errors = new ArrayObject;
        Log::listen(fn (MessageLogged $log) => $log->level === 'error' ? $errors->append([$log->message, $log->context]) : null);

        return $errors;
    };
});

test('sec_9_visitor_gets_401', function () {
    $id = Notices::stored($this->storeUser);
    $before = Notices::snapshot();

    foreach (['', '/unread-count', "/{$id}"] as $path) {
        Reviews::get(null, Notices::BASE.$path)->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
    }
    Notices::read(null, $id)->assertStatus(401);
    Notices::listen(null, "private-users.{$this->storeUser}")->assertStatus(401);

    expect(Notices::snapshot())->toBe($before);
});

test('sec_9_suspended_user_cannot_listen_again', function () {
    Notices::reverb();
    DB::table('users')->where('id', $this->storeUser)->update(['status' => 'suspended']);

    Notices::listen($this->session, "private-users.{$this->storeUser}")->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
});

test('sec_9_channel_answer_signs_the_user', function () {
    $reverb = Notices::reverb();
    $channel = "private-users.{$this->storeUser}";

    $answer = Notices::listen($this->session, $channel)->assertOk()->json();

    // Reverb stores the signed `user_id` with the connection; closing a user's connections looks it up.
    expect(array_keys($answer))->toEqualCanonicalizing(['auth', 'channel_data'])
        ->and(json_decode($answer['channel_data'], true))->toBe(['user_id' => (string) $this->storeUser])
        ->and($answer['auth'])->toBe('live-key:'.hash_hmac('sha256', Notices::SOCKET.":{$channel}:{$answer['channel_data']}", $reverb->signingKey));
});

test('sec_9_other_channel_names_are_refused', function () {
    Notices::reverb();
    $id = $this->storeUser;

    foreach (["users.{$id}", "presence-users.{$id}", "private-users.{$id}x", "private-users.0{$id}",
        "private-encrypted-users.{$id}", 'private-users.', '', null, ["private-users.{$id}"]] as $name) {
        Notices::listen($this->session, $name)->assertStatus(403)->assertJsonPath('code', 'Forbidden');
    }
    foreach (['', 'abc', '1234', '1234.5678:private-users.1', null, ['1234.5678']] as $socket) {
        Notices::listen($this->session, "private-users.{$id}", $socket)->assertStatus(403)->assertJsonPath('code', 'Forbidden');
    }
});

test('sec_9_no_live_channel_without_reverb', function () {
    config(['broadcasting.default' => 'null']);

    Notices::listen($this->session, "private-users.{$this->storeUser}")->assertStatus(403)->assertJsonPath('code', 'Forbidden');
});

test('sec_9_requests_without_csrf_return_419', function () {
    Notices::reverb();
    $id = Notices::stored($this->storeUser);
    $before = Notices::snapshot();
    config(['sanctum.middleware.validate_csrf_token' => StrictCsrf::class]);

    Notices::read($this->session, $id)->assertStatus(419)->assertJsonPath('code', 'CsrfTokenMismatch');
    Notices::listen($this->session, "private-users.{$this->storeUser}")->assertStatus(419)->assertJsonPath('code', 'CsrfTokenMismatch');

    expect(Notices::snapshot())->toBe($before);
});

test('sec_9_rolled_back_transaction_broadcasts_nothing', function () {
    $reverb = Notices::reverb();
    $order = ($this->order)();

    DB::beginTransaction();
    Incoming::act($this->supplierSession, $order, 'confirmation')->assertOk();
    expect(DB::table('notifications')->count())->toBe(1);
    DB::rollBack();

    expect(DB::table('notifications')->count())->toBe(0)->and($reverb->history)->toBe([]);
});

test('sec_9_broadcast_waits_for_the_commit', function () {
    $reverb = Notices::reverb();
    $order = ($this->order)();

    DB::beginTransaction();
    Incoming::act($this->supplierSession, $order, 'confirmation')->assertOk();
    expect($reverb->history)->toBe([]);
    DB::commit();

    expect($reverb->events())->toHaveCount(1);
});

test('sec_9_reverb_failure_keeps_the_action', function () {
    Notices::reverb([new Response(500, [], 'down')]);
    $errors = ($this->loggedErrors)();
    $order = ($this->order)();

    Incoming::act($this->supplierSession, $order, 'rejection', ['reason' => 'out of stock'])->assertOk();

    expect(Incoming::status($order))->toBe('rejected')
        ->and(Notices::get($this->session)->json('unread_count'))->toBe(1);
    expect($errors->getArrayCopy())->toBe([['broadcast_failed', [
        'event' => 'broadcast_failed', 'user_id' => $this->storeUser, 'type' => 'order.status_changed',
    ]]]);
});

test('sec_9_each_administrator_gets_an_own_event', function () {
    $reverb = Notices::reverb();
    $admins = [Accounts::admin('one@stocklink.test'), Accounts::admin('two@stocklink.test')];
    $applicant = Reviews::registration('new@store.test');

    app(AdminNotifier::class)->registrationSubmitted($applicant);

    $rows = DB::table('notifications')->where('type', 'registration.submitted')->pluck('id', 'notifiable_id');
    $everyAdmin = DB::table('users')->where('role', 'admin')->orderBy('id')->pluck('id')->all();
    expect($everyAdmin)->toContain(...$admins)
        ->and($rows)->toHaveCount(count($everyAdmin))
        ->and(array_merge(...array_column($reverb->events(), 'channels')))->toBe(array_map(fn (int $id) => "private-users.{$id}", $everyAdmin));
    foreach ($reverb->events() as $index => $event) {
        expect($event['data']['id'])->toBe($rows[$everyAdmin[$index]])
            ->and($event['data']['registration_id'])->toBe($applicant)
            ->and($event['data']['order_id'])->toBeNull();
    }
});

test('sec_9_reverb_rejects_client_events', function () {
    $app = config('reverb.apps.apps.0');

    expect($app['accept_client_events_from'])->toBe('none')
        ->and($app['allowed_origins'])->toBe([parse_url(config('app.url'), PHP_URL_HOST)])
        ->and($app['max_connections'])->toBeInt()->toBeGreaterThan(0)->toBeLessThanOrEqual(1000)
        ->and($app['rate_limiting']['enabled'])->toBeTrue();
});

test('sec_9_deactivation_terminates_connections', function () {
    $reverb = Notices::reverb();

    app(LiveConnections::class)->close($this->storeUser);

    expect($reverb->paths())->toBe(["POST /apps/live-app/users/{$this->storeUser}/terminate_connections"]);
});

test('sec_9_closing_connections_survives_a_reverb_that_is_down', function () {
    Notices::reverb([new Response(500, [], 'down')]);
    $errors = ($this->loggedErrors)();

    app(LiveConnections::class)->close($this->storeUser);

    expect($errors->getArrayCopy())->toBe([['live_connections_not_closed', [
        'event' => 'live_connections_not_closed', 'user_id' => $this->storeUser,
    ]]]);
});

test('sec_9_closing_connections_without_reverb_does_nothing', function () {
    config(['broadcasting.default' => 'null']);
    $errors = ($this->loggedErrors)();

    app(LiveConnections::class)->close($this->storeUser);

    expect($errors->getArrayCopy())->toBe([]);
});

test('sec_9_fields_are_exact', function () {
    $id = Notices::stored($this->storeUser, 'order.status_changed',
        ['reference' => 'SL-20261228-000031', 'order_id' => 31, 'status' => 'rejected', 'reason_code' => 'supplier_reason', 'reason' => 'Closed']);
    $item = [
        'id' => $id, 'type' => 'order.status_changed',
        'text' => 'The supplier rejected your order SL-20261228-000031. Reason: Closed',
        'status' => 'rejected', 'order_id' => 31, 'registration_id' => null,
        'is_read' => false, 'created_at' => '2026-12-28T10:00:00+00:00',
    ];

    expect(Notices::get($this->session)->json())->toBe([
        'items' => [$item], 'total' => 1, 'unread_count' => 1, 'channel' => "users.{$this->storeUser}",
    ])->and(Notices::get($this->session, "/{$id}")->json())->toBe($item);
});

test('sec_9_list_page_has_50', function () {
    foreach (range(1, 51) as $i) {
        $ids[] = Notices::stored($this->storeUser, at: now()->subMinutes($i));
    }
    $page = fn (string $query) => Notices::get($this->session, $query)->assertOk()->json();

    expect(array_column($page('')['items'], 'id'))->toBe(array_slice($ids, 0, 50))
        ->and(array_column($page('?page=2')['items'], 'id'))->toBe([$ids[50]])
        ->and($page('?page=2')['total'])->toBe(51)
        ->and($page('?page=2')['unread_count'])->toBe(51);
    foreach (['?page=3', '?page=0', '?page=99999999999999999999'] as $query) {
        expect($page($query)['items'])->toBe([])->and($page($query)['total'])->toBe(51);
    }
    expect($page('?user_id='.$this->supplierUser.'&per_page=1')['items'])->toHaveCount(50);
});

test('sec_9_impossible_ids_are_not_found', function (string $id) {
    Notices::stored($this->storeUser);
    $before = Notices::snapshot();

    Notices::get($this->session, "/{$id}")->assertStatus(404)->assertJsonPath('code', 'NotFound');
    Notices::read($this->session, $id)->assertStatus(404)->assertJsonPath('code', 'NotFound');

    expect(Notices::snapshot())->toBe($before);
})->with(['1', 'abc', "1'%20or%20'1'='1", '019b0000-0000-7000-8000-000000000009']);

test('sec_9_rate_limit_returns_429', function () {
    $id = Notices::stored($this->storeUser);
    foreach (range(1, 60) as $i) {
        Notices::get($this->session, $i % 2 === 0 ? '' : '/unread-count')->assertOk();
    }

    Notices::read($this->session, $id)->assertStatus(429)->assertJsonPath('code', 'RateLimited')->assertHeader('Retry-After');

    expect(DB::table('notifications')->where('id', $id)->value('read_at'))->toBeNull();
});

test('sec_9_csp_allows_only_the_live_host', function (array $options, string $source) {
    Notices::reverb();
    config(['broadcasting.connections.reverb.options' => $options]);

    $csp = $this->get('/login')->assertOk()->headers->get('Content-Security-Policy');

    expect($csp)->toContain("connect-src 'self' {$source};");
})->with([
    'production' => [['host' => 'live.stocklink.test', 'port' => 443, 'scheme' => 'https', 'useTLS' => true], 'wss://live.stocklink.test'],
    'another port' => [['host' => 'live.stocklink.test', 'port' => 8443, 'scheme' => 'https', 'useTLS' => true], 'wss://live.stocklink.test:8443'],
    'a local server without TLS' => [['host' => '127.0.0.1', 'port' => 8080, 'scheme' => 'http', 'useTLS' => false], 'ws://127.0.0.1:8080'],
]);

test('sec_9_page_never_contains_the_signing_key', function () {
    $reverb = Notices::reverb();

    $page = $this->get('/login')->assertOk()->getContent();

    expect($page)->toContain('live-key')->not->toContain($reverb->signingKey)->not->toContain('live-app');
});
