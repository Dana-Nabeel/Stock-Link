<?php

use App\Infrastructure\Identity\Mail\RejectionEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Tests\Support\Reviews;
use Tests\Support\StrictCsrf;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
    [$this->adminId, $this->admin] = Reviews::adminSession();
});

test('sec_14_approve_without_csrf_returns_419', function (string $action) {
    config(['sanctum.middleware.validate_csrf_token' => StrictCsrf::class]);
    $id = Reviews::registration('owner@alnoor.test', 'store');
    $before = Reviews::snapshot();

    Reviews::post($this->admin, "/api/admin/registrations/{$id}/{$action}", ['reason' => 'A reason.'])
        ->assertStatus(419)
        ->assertJsonPath('code', 'CsrfTokenMismatch');

    expect(Reviews::snapshot())->toBe($before);
    Mail::assertNothingQueued();
})->with(['approval', 'rejection']);

test('sec_14_headers_forbid_framing', function () {
    $id = Reviews::registration('owner@alnoor.test', 'store');

    foreach (['/api/admin/registrations', "/api/admin/registrations/{$id}", '/admin/registrations'] as $uri) {
        $response = str_starts_with($uri, '/api') ? Reviews::get($this->admin, $uri) : $this->get($uri);
        $response->assertHeader('X-Frame-Options', 'DENY');
        expect($response->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'");
    }
});

test('sec_14_mail_escapes_markdown_in_reason', function () {
    $id = Reviews::registration('owner@alnoor.test', 'store', name: '<b>Bold</b> [name](https://evil.test)');
    $reason = 'See [the fix](https://evil.test/phish) and <script>alert(1)</script> **now**';

    Reviews::post($this->admin, "/api/admin/registrations/{$id}/rejection", ['reason' => $reason])->assertOk();

    $html = Mail::queued(RejectionEmail::class)->first()->render();
    expect($html)->not->toContain('<script>')
        ->and($html)->not->toContain('href="https://evil.test')
        ->and($html)->not->toContain('<strong>now</strong>')
        ->and($html)->not->toContain('<b>Bold</b>')
        ->and($html)->toContain(e($reason));
});

test('sec_14_logs_contain_no_applicant_fields', function () {
    $records = [];
    Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$records) {
        $records[] = [$event->message, $event->context];
    });
    $first = Reviews::registration('first@alnoor.test', 'store', name: 'Distinct Person', business: 'Distinct Business');
    $second = Reviews::registration('second@alnoor.test', 'supplier', name: 'Other Person', business: 'Other Business');

    Reviews::get($this->admin, '/api/admin/registrations');
    Reviews::get($this->admin, "/api/admin/registrations/{$first}");
    Reviews::post($this->admin, "/api/admin/registrations/{$first}/approval");
    Reviews::post($this->admin, "/api/admin/registrations/{$second}/rejection", ['reason' => 'Distinct reason text']);

    $written = json_encode($records, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    foreach (['first@alnoor.test', 'second@alnoor.test', 'Distinct Person', 'Distinct Business', 'Other Business',
        Reviews::profile($first)->phone, 'Distinct reason text'] as $field) {
        expect($written)->not->toContain($field);
    }
});

test('sec_14_admin_rate_limit_returns_429', function () {
    foreach (range(1, 60) as $i) {
        Reviews::get($this->admin, '/api/admin/registrations')->assertOk();
    }

    Reviews::get($this->admin, '/api/admin/registrations')
        ->assertStatus(429)
        ->assertJsonPath('code', 'RateLimited')
        ->assertHeader('Retry-After');

    // The limit is per user: another administrator is not affected.
    [, $other] = Reviews::adminSession('second-admin@stocklink.test');
    Reviews::get($other, '/api/admin/registrations')->assertOk();
});
