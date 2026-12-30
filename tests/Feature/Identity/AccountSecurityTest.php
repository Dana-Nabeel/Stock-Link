<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Support\Browse;
use Tests\Support\Deactivation;
use Tests\Support\Reviews;
use Tests\Support\StrictCsrf;

/* Threat model 11: who may call the account routes, CSRF, framing, the audit entries, and what leaves the server. */
uses(RefreshDatabase::class);

beforeEach(function () {
    [$this->adminId, $this->admin] = Reviews::adminSession();
    [$this->supplierUser] = Browse::supplier('Distinct Business');
});

test('sec_11_without_csrf_returns_419', function (string $action) {
    config(['sanctum.middleware.validate_csrf_token' => StrictCsrf::class]);
    $before = Deactivation::snapshot();

    Deactivation::act($this->admin, $this->supplierUser, $action)
        ->assertStatus(419)->assertJsonPath('code', 'CsrfTokenMismatch');

    expect(Deactivation::snapshot())->toBe($before);
})->with(['deactivation', 'reactivation']);

test('sec_2_headers_forbid_framing', function () {
    foreach ([Deactivation::BASE, Deactivation::BASE."/{$this->supplierUser}", '/admin/accounts'] as $uri) {
        $response = str_starts_with($uri, '/api') ? Reviews::get($this->admin, $uri) : $this->get($uri);
        $response->assertHeader('X-Frame-Options', 'DENY');
        expect($response->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'");
    }
});

test('sec_11_only_an_administrator_reads_accounts', function () {
    $uris = [Deactivation::BASE, Deactivation::BASE."/{$this->supplierUser}"];
    foreach ($uris as $uri) {
        Reviews::get(null, $uri)->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
    }

    foreach ([Reviews::memberSession('supplier'), Reviews::memberSession('store')] as $session) {
        foreach ($uris as $uri) {
            Reviews::get($session, $uri)->assertStatus(403)->assertJsonPath('code', 'Forbidden');
        }
    }
});

test('sec_11_a_visitor_changes_nothing', function () {
    $before = Deactivation::snapshot();

    foreach (['deactivation', 'reactivation'] as $action) {
        Deactivation::act(null, $this->supplierUser, $action)->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
    }

    expect(Deactivation::snapshot())->toBe($before);
});

test('sec_11_deactivate_and_reactivate_write_audit_entries', function () {
    $this->freezeSecond();

    Deactivation::act($this->admin, $this->supplierUser)->assertOk();
    Deactivation::act($this->admin, $this->supplierUser, 'reactivation')->assertOk();

    $entries = DB::table('audit_log')->orderBy('id')->get()->map(fn (object $row) => [
        $row->actor_id, $row->action, $row->target_type, $row->target_id,
        json_decode($row->old_values, true), json_decode($row->new_values, true),
    ])->all();
    expect($entries)->toBe([
        [$this->adminId, 'account.deactivated', 'user', $this->supplierUser, ['status' => 'active'], ['status' => 'suspended']],
        [$this->adminId, 'account.reactivated', 'user', $this->supplierUser, ['status' => 'suspended'], ['status' => 'active']],
    ]);
});

test('sec_11_an_unknown_account_is_not_found', function (string $id) {
    $before = Deactivation::snapshot();

    foreach (['deactivation', 'reactivation'] as $action) {
        Deactivation::act($this->admin, $id, $action)->assertStatus(404)->assertJsonPath('code', 'NotFound');
    }

    expect(Deactivation::snapshot())->toBe($before);
})->with(['999999', 'text', '1.5', '99999999999999999999']);

test('sec_11_the_list_has_no_contact_details', function () {
    $body = Reviews::get($this->admin, Deactivation::BASE)->assertOk()->getContent();

    expect($body)->toContain('Distinct Business')
        ->not->toContain((string) DB::table('users')->where('id', $this->supplierUser)->value('email'))
        ->not->toContain(Reviews::profile($this->supplierUser)->phone);
});

test('sec_11_logs_contain_no_personal_data', function () {
    $records = [];
    Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$records) {
        $records[] = [$event->message, $event->context];
    });

    Reviews::get($this->admin, Deactivation::BASE.'?search=Distinct');
    Reviews::get($this->admin, Deactivation::BASE."/{$this->supplierUser}");
    Deactivation::act($this->admin, $this->supplierUser)->assertOk();

    $written = json_encode($records, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    foreach (['Distinct', DB::table('users')->where('id', $this->supplierUser)->value('email'), Reviews::profile($this->supplierUser)->phone] as $field) {
        expect($written)->not->toContain($field);
    }
});

test('sec_11_the_routes_allow_60_requests_a_minute', function () {
    foreach (range(1, 30) as $i) {
        Reviews::get($this->admin, Deactivation::BASE)->assertOk();
        Reviews::get($this->admin, Deactivation::BASE."/{$this->supplierUser}")->assertOk();
    }

    Deactivation::act($this->admin, $this->supplierUser)->assertStatus(429)->assertJsonPath('code', 'RateLimited')->assertHeader('Retry-After');
    expect(Deactivation::status($this->supplierUser))->toBe('active');
});
