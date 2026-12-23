<?php

use App\Domain\Identity\Ports\PasswordHasher;
use App\Infrastructure\Identity\Mail\RegistrationAttemptEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Support\Identity;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->travelTo(now()->startOfMinute()));

test('sec_13_registration_stores_time_and_ip', function () {
    Mail::fake();

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
        ->postJson('/api/registrations', Identity::storeForm())->assertStatus(202);

    $user = Identity::user('owner@alnoor.test');
    $profile = Identity::profile($user->id);
    expect($profile->registered_ip)->toBe('203.0.113.7')
        ->and($profile->created_at)->toBe(now()->toDateTimeString())
        ->and($user->created_at)->toBe(now()->toDateTimeString());
});

test('sec_13_reapplication_stores_ip', function () {
    Mail::fake();
    $userId = Identity::applicant('owner@alnoor.test', 'store', verified: true, approval: 'rejected');
    $this->postJson('/api/registrations', Identity::storeForm())->assertStatus(202);
    $token = Identity::lastReapplicationToken('owner@alnoor.test');

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.4'])->postJson('/api/reapplications', [
        'token' => $token, 'name' => 'New Name', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass',
        'business_name' => 'New Business', 'license_number' => null, 'phone' => '0591231234',
    ])->assertStatus(200);

    expect(Identity::profile($userId)->registered_ip)->toBe('198.51.100.4');
});

test('sec_13_one_hash_per_registration_both_paths', function (Closure $given) {
    Mail::fake();
    $given();
    $spy = new class(app(PasswordHasher::class)) implements PasswordHasher
    {
        public int $calls = 0;

        public function __construct(private PasswordHasher $inner) {}

        public function hash(string $plain): string
        {
            $this->calls++;

            return $this->inner->hash($plain);
        }
    };
    app()->instance(PasswordHasher::class, $spy);

    $this->postJson('/api/registrations', Identity::storeForm())->assertStatus(202);

    expect($spy->calls)->toBe(1);
})->with([
    'new email' => [fn () => null],
    'unverified account' => [fn () => Identity::applicant('owner@alnoor.test')],
    'verified approved account' => [fn () => Identity::applicant('owner@alnoor.test', 'store', true, 'approved')],
    'rejected account' => [fn () => Identity::applicant('owner@alnoor.test', 'store', true, 'rejected')],
]);

test('sec_13_queued_mail_payload_is_encrypted', function () {
    config(['queue.default' => 'database']);

    $this->postJson('/api/registrations', Identity::storeForm())->assertStatus(202);

    $payload = DB::table('jobs')->sole()->payload;
    $link = DB::table('email_links')->sole();
    expect($payload)->not->toContain('owner@alnoor.test')
        ->and($payload)->not->toContain('verify-email')
        ->and($payload)->not->toContain($link->token_hash);

    // The queued command itself is ciphertext under the application key; Laravel keeps only the class name outside it.
    $command = json_decode($payload, true, flags: JSON_THROW_ON_ERROR)['data']['command'];
    expect($command)->not->toContain('VerificationEmail')
        ->and(Crypt::decryptString($command))->toContain('VerificationEmail');
});

test('sec_13_attempt_email_has_no_visitor_text', function () {
    Mail::fake();
    Identity::applicant('owner@alnoor.test', 'store', verified: true, approval: 'approved');

    $this->postJson('/api/registrations', Identity::storeForm([
        'name' => 'Click https://evil.test/reset now',
        'business_name' => 'Urgent: your account is closed',
        'phone' => '+1 555 PHISH',
    ]))->assertStatus(202);

    Mail::assertQueued(RegistrationAttemptEmail::class, function (RegistrationAttemptEmail $mail): bool {
        $html = $mail->render();

        return ! str_contains($html, 'evil.test')
            && ! str_contains($html, 'Click')
            && ! str_contains($html, 'Urgent')
            && ! str_contains($html, 'PHISH');
    });
});

test('sec_13_ip_rate_limit_returns_429', function (string $uri) {
    Mail::fake();
    foreach (range(1, 5) as $i) {
        $this->postJson($uri, Identity::storeForm(['email' => "visitor{$i}@limit.test", 'token' => str_repeat('b', 64)]));
    }
    $before = Identity::snapshot();

    $response = $this->postJson($uri, Identity::storeForm(['email' => 'sixth@limit.test', 'token' => str_repeat('b', 64)]));

    $response->assertStatus(429)->assertJsonPath('code', 'RateLimited')->assertHeader('Retry-After');
    expect(Identity::snapshot())->toBe($before);

    $this->travel(61)->seconds();
    expect($this->postJson($uri, Identity::storeForm(['email' => 'later@limit.test', 'token' => str_repeat('b', 64)]))->status())->not->toBe(429);
})->with(['/api/registrations', '/api/email-verifications', '/api/reapplications']);

test('sec_13_link_routes_send_no_referrer', function () {
    $this->postJson('/api/email-verifications', ['token' => str_repeat('c', 64)])
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get('/verify-email/'.str_repeat('c', 64))
        ->assertOk()
        ->assertHeader('Referrer-Policy', 'no-referrer');
});

test('sec_13_error_body_shape_and_language', function () {
    // The test client sends "Accept-Language: en-us" unless told otherwise, so each case names its header.
    $noLanguage = $this->postJson('/api/email-verifications', ['token' => 'x'], ['Accept-Language' => '']);
    $arabic = $this->postJson('/api/email-verifications', ['token' => 'x'], ['Accept-Language' => 'ar']);
    $english = $this->postJson('/api/email-verifications', ['token' => 'x'], ['Accept-Language' => 'en']);

    $arabic->assertStatus(410)->assertJsonStructure(['code', 'message', 'details']);
    expect($noLanguage->json('message'))->toBe($arabic->json('message'))
        ->and($arabic->json('message'))->not->toBe($english->json('message'))
        ->and(preg_match('/\p{Arabic}/u', $arabic->json('message')))->toBe(1)
        ->and(preg_match('/\p{Arabic}/u', $english->json('message')))->toBe(0);
});
