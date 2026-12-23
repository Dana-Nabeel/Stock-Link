<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\Support\Identity;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
    $this->travelTo(now()->startOfMinute());
});

function verify(string $token): TestResponse
{
    return test()->postJson('/api/email-verifications', ['token' => $token], ['Accept-Language' => 'en']);
}

test('ac_13_3', function () {
    $firstAdmin = Identity::admin('first-admin@stocklink.test');
    $secondAdmin = Identity::admin('second-admin@stocklink.test');
    test()->postJson('/api/registrations', Identity::supplierForm())->assertStatus(202);
    $token = Identity::lastVerificationToken('sales@almajd.test');
    $userId = Identity::user('sales@almajd.test')->id;

    $this->travel(24 * 60 - 1)->minutes();
    $verifiedAt = now()->toDateTimeString();
    verify($token)->assertStatus(200)->assertJsonPath('code', 'EmailVerified');

    expect(Identity::user('sales@almajd.test')->email_verified_at)->toBe($verifiedAt);
    foreach ([$firstAdmin, $secondAdmin] as $adminId) {
        $notification = DB::table('notifications')->where('notifiable_id', $adminId)->sole();
        expect($notification->type)->toBe('registration.submitted')
            ->and(json_decode($notification->data, true)['user_id'])->toBe($userId);
    }
    expect(DB::table('notifications')->count())->toBe(2)
        ->and(Identity::pendingQueueUserIds())->toBe([$userId])
        ->and(Identity::profile($userId)->approval_status)->toBe('pending');

    verify($token)->assertStatus(410)->assertJsonPath('code', 'LinkExpired');
});

test('ac_13_4', function (int $minutesLater, bool $usedBefore) {
    Identity::admin();
    test()->postJson('/api/registrations', Identity::storeForm())->assertStatus(202);
    $token = Identity::lastVerificationToken('owner@alnoor.test');
    if ($usedBefore) {
        verify($token)->assertStatus(200);
    }
    $this->travel($minutesLater)->minutes();
    $before = Identity::snapshot();

    verify($token)->assertStatus(410)->assertJsonPath('code', 'LinkExpired');

    expect(Identity::snapshot())->toBe($before);
})->with([
    'exactly 24 h' => [24 * 60, false],
    'after 24 h' => [24 * 60 + 1, false],
    'second use' => [1, true],
]);

test('ac_13_4_unknown_token', function () {
    $before = Identity::snapshot();

    verify(str_repeat('a', 64))->assertStatus(410)->assertJsonPath('code', 'LinkExpired');

    expect(Identity::snapshot())->toBe($before);
});

test('ac_13_5_older_link_stops_working', function () {
    test()->postJson('/api/registrations', Identity::storeForm())->assertStatus(202);
    $older = Identity::lastVerificationToken('owner@alnoor.test');
    Mail::fake();
    $this->travel(2)->minutes();
    test()->postJson('/api/registrations', Identity::storeForm())->assertStatus(202);
    $newer = Identity::lastVerificationToken('owner@alnoor.test');

    verify($older)->assertStatus(410);
    verify($newer)->assertStatus(200);
});
