<?php

use App\Infrastructure\Identity\Mail\ApprovalEmail;
use App\Infrastructure\Identity\Mail\ReapplicationEmail;
use App\Infrastructure\Identity\Mail\RejectionEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\Support\Accounts;
use Tests\Support\Identity;
use Tests\Support\Reviews;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
    $this->travelTo(now()->setTime(10, 0));
    [$this->adminId, $this->admin] = Reviews::adminSession();
});

const QUEUE = '/api/admin/registrations';

function approve(?string $session, int|string $id): TestResponse
{
    return Reviews::post($session, QUEUE."/{$id}/approval");
}

function reject(?string $session, int|string $id, ?string $reason): TestResponse
{
    return Reviews::post($session, QUEUE."/{$id}/rejection", $reason === null ? [] : ['reason' => $reason]);
}

test('ac_14_1', function () {
    $storeA = Reviews::registration('a@store.test', 'store', submittedAt: '2026-12-20 09:00:00', license: null, name: 'Store A', business: 'Store A Co');
    $supplierB = Reviews::registration('b@supplier.test', 'supplier', submittedAt: '2026-12-21 09:00:00', name: 'Supplier B', business: 'Supplier B Co');
    $storeC = Reviews::registration('c@store.test', 'store', submittedAt: '2026-12-22 09:00:00', license: '562-333', name: 'Store C', business: 'Store C Co');
    $supplierD = Reviews::registration('d@supplier.test', 'supplier', submittedAt: '2026-12-19 09:00:00', name: 'Supplier D', business: 'Supplier D Co');
    Reviews::registration('approved@store.test', 'store', 'approved', submittedAt: '2026-12-18 09:00:00');
    Reviews::registration('unverified@store.test', 'store', verified: false);

    $response = Reviews::get($this->admin, QUEUE)->assertOk();

    expect($response->json('total'))->toBe(4)
        ->and(array_keys($response->json()))->toBe(['items', 'total'])
        ->and($response->json('items'))->toBe([
            ['id' => $supplierD, 'role' => 'supplier', 'name' => 'Supplier D', 'business_name' => 'Supplier D Co', 'license_number' => '562-000-222'],
            ['id' => $storeA, 'role' => 'store', 'name' => 'Store A', 'business_name' => 'Store A Co', 'license_number' => null],
            ['id' => $supplierB, 'role' => 'supplier', 'name' => 'Supplier B', 'business_name' => 'Supplier B Co', 'license_number' => '562-000-222'],
            ['id' => $storeC, 'role' => 'store', 'name' => 'Store C', 'business_name' => 'Store C Co', 'license_number' => '562-333'],
        ]);
});

test('ac_14_2', function () {
    $id = Reviews::registration('owner@alnoor.test', 'store', submittedAt: '2026-12-20 09:30:00', license: null, name: 'Mohammed Salem', business: 'Al-Noor Store');

    $details = Reviews::get($this->admin, QUEUE."/{$id}")->assertOk()->json();

    expect($details)->toBe([
        'id' => $id,
        'role' => 'store',
        'name' => 'Mohammed Salem',
        'business_name' => 'Al-Noor Store',
        'license_number' => null,
        'email' => 'owner@alnoor.test',
        'phone' => Reviews::profile($id)->phone,
        'submitted_at' => '2026-12-20T09:30:00+00:00',
    ]);
});

test('ac_14_3', function () {
    $ids = [
        'approved' => Reviews::registration('approved@store.test', 'store', 'approved'),
        'rejected' => Reviews::registration('rejected@store.test', 'supplier', 'rejected'),
        'unverified' => Reviews::registration('unverified@store.test', 'store', verified: false),
        'administrator' => $this->adminId,
        'no user' => 999_999,
        'not a number' => 'abc',
    ];

    $bodies = [];
    foreach ($ids as $case => $id) {
        $response = Reviews::get($this->admin, QUEUE."/{$id}");
        expect($response->status(), $case)->toBe(404);
        $bodies[$case] = $response->json();
    }

    expect($bodies['approved']['code'])->toBe('NotFound')
        ->and(array_unique(array_map('json_encode', $bodies)))->toHaveCount(1);
});

test('ac_14_4', function (string $role) {
    $id = Reviews::registration("{$role}@applicant.test", $role);

    approve($this->admin, $id)->assertOk()->assertJsonPath('code', 'RegistrationApproved');

    $profile = Reviews::profile($id);
    expect($profile->approval_status)->toBe('approved')
        ->and((int) $profile->decided_by)->toBe($this->adminId)
        ->and($profile->decided_at)->toBe(now()->format('Y-m-d H:i:s'));
    Mail::assertQueued(ApprovalEmail::class, fn (ApprovalEmail $mail) => $mail->hasTo("{$role}@applicant.test"));
    Mail::assertQueuedCount(1);
    Mail::assertNothingSent();
    $rendered = Mail::queued(ApprovalEmail::class)->first()->render();
    expect($rendered)->not->toContain(Accounts::password());

    Accounts::login("{$role}@applicant.test")->assertOk()->assertJsonPath('role', $role);
})->with(['supplier', 'store']);

test('ac_14_5', function (?string $reason) {
    $id = Reviews::registration('owner@alnoor.test', 'store');
    $before = Reviews::snapshot();

    reject($this->admin, $id, $reason)
        ->assertStatus(422)
        ->assertJsonPath('code', 'ValidationFailed')
        ->assertJsonStructure(['details' => ['errors' => ['reason']]]);

    expect(Reviews::snapshot())->toBe($before);
    Mail::assertNothingQueued();
})->with([
    'no reason' => [null],
    'blank' => ["  \u{200B}ـ "],
    '501 characters after trimming' => [' '.str_repeat('ر', 501).' '],
]);

test('ac_14_6', function (string $role, string $reason) {
    $id = Reviews::registration("{$role}@applicant.test", $role);

    reject($this->admin, $id, $reason)->assertOk()->assertJsonPath('code', 'RegistrationRejected');

    $profile = Reviews::profile($id);
    expect($profile->approval_status)->toBe('rejected')
        ->and($profile->rejection_reason)->toBe(trim($reason))
        ->and((int) $profile->decided_by)->toBe($this->adminId)
        ->and($profile->decided_at)->toBe(now()->format('Y-m-d H:i:s'));
    Mail::assertQueued(RejectionEmail::class, fn (RejectionEmail $mail) => $mail->hasTo("{$role}@applicant.test")
        && str_contains($mail->render(), e(trim($reason))));
    Mail::assertQueuedCount(1);
})->with([
    'supplier' => ['supplier', ' The license number could not be checked. '],
    'store, exactly 500' => ['store', str_repeat('ر', 500)],
]);

test('ac_14_7', function (string $approval, ?string $reason) {
    $id = Reviews::registration('decided@store.test', 'store', $approval);
    $before = Reviews::snapshot();

    approve($this->admin, $id)->assertStatus(409)->assertJsonPath('code', 'NotPending');
    reject($this->admin, $id, $reason)->assertStatus(409)->assertJsonPath('code', 'NotPending');

    expect(Reviews::snapshot())->toBe($before);
    Mail::assertNothingQueued();
})->with([
    'approved, valid reason' => ['approved', 'A reason.'],
    'rejected, blank reason' => ['rejected', ' '],
]);

test('ac_14_8', function (string $case) {
    $id = match ($case) {
        'unverified' => Reviews::registration('unverified@store.test', 'store', verified: false),
        'administrator' => $this->adminId,
        'no user' => 999_999,
    };
    $before = Reviews::snapshot();

    approve($this->admin, $id)->assertStatus(404)->assertJsonPath('code', 'NotFound');
    reject($this->admin, $id, 'A reason.')->assertStatus(404)->assertJsonPath('code', 'NotFound');

    expect(Reviews::snapshot())->toBe($before);
    Mail::assertNothingQueued();
})->with(['unverified', 'administrator', 'no user']);

test('ac_14_9', function (string $role) {
    $member = Reviews::memberSession($role);
    $id = Reviews::registration('owner@alnoor.test', 'store');
    $before = Reviews::snapshot();

    foreach ([$id, 999_999] as $target) {
        Reviews::get($member, QUEUE)->assertStatus(403)->assertJsonPath('code', 'Forbidden');
        Reviews::get($member, QUEUE."/{$target}")->assertStatus(403)->assertJsonPath('code', 'Forbidden');
        approve($member, $target)->assertStatus(403)->assertJsonPath('code', 'Forbidden');
        reject($member, $target, 'A reason.')->assertStatus(403)->assertJsonPath('code', 'Forbidden');
    }

    expect(Reviews::snapshot())->toBe($before);
    Mail::assertNothingQueued();
})->with(['supplier', 'store']);

test('ac_14_10', function () {
    $id = Reviews::registration('owner@alnoor.test', 'store');
    $before = Reviews::snapshot();

    Reviews::get(null, QUEUE)->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
    Reviews::get(null, QUEUE."/{$id}")->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
    approve(null, $id)->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
    reject(null, $id, 'A reason.')->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');

    expect(Reviews::snapshot())->toBe($before);
});

test('ac_14_12', function () {
    $a = Reviews::registration('owner@alnoor.test', 'store', 'rejected', submittedAt: '2026-12-20 09:00:00');
    $b = Reviews::registration('b@store.test', 'store', submittedAt: '2026-12-21 09:00:00');

    // A registers again with its email, gets the re-application link (Story 13) and uses it at T3.
    test()->postJson('/api/registrations', Identity::storeForm())->assertStatus(202);
    $token = Identity::lastReapplicationToken('owner@alnoor.test');
    Mail::assertQueued(ReapplicationEmail::class);
    $form = Identity::storeForm();
    test()->postJson('/api/reapplications', [
        'token' => $token,
        'name' => $form['name'],
        'password' => $form['password'],
        'password_confirmation' => $form['password_confirmation'],
        'business_name' => $form['business_name'],
        'license_number' => $form['license_number'],
        'phone' => $form['phone'],
    ])->assertOk();

    $queue = Reviews::get($this->admin, QUEUE)->json('items');
    $details = Reviews::get($this->admin, QUEUE."/{$a}")->json();
    $profile = Reviews::profile($a);

    expect(array_column($queue, 'id'))->toBe([$b, $a])
        ->and($details['submitted_at'])->toBe(now()->toIso8601String())
        ->and(array_keys($details))->not->toContain('decided_by', 'decided_at', 'rejection_reason')
        ->and($profile->decided_by)->toBeNull()
        ->and($profile->decided_at)->toBeNull();
});

test('sec_14_queue_page_has_50', function () {
    foreach (range(1, 51) as $i) {
        Reviews::registration("applicant{$i}@queue.test", 'store', submittedAt: now()->subMinutes(100 - $i)->format('Y-m-d H:i:s'));
    }

    $first = Reviews::get($this->admin, QUEUE.'?page=1')->json();
    $second = Reviews::get($this->admin, QUEUE.'?page=2')->json();
    $outside = Reviews::get($this->admin, QUEUE.'?page=3')->json();
    $nonsense = Reviews::get($this->admin, QUEUE.'?page=abc&sort=email')->json();

    expect($first['total'])->toBe(51)
        ->and($first['items'])->toHaveCount(50)
        ->and($second['items'])->toHaveCount(1)
        ->and($outside)->toBe(['items' => [], 'total' => 51])
        ->and($nonsense['items'])->toBe($first['items']);
    expect(DB::table('stores')->count())->toBe(51);
});
