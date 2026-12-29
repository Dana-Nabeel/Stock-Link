<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;
use Tests\Support\Browse;
use Tests\Support\Cart;
use Tests\Support\Catalog;
use Tests\Support\Incoming;
use Tests\Support\Notices;
use Tests\Support\Orders;

uses(RefreshDatabase::class);

/* Story 9 (docs/foundation/02-spec.md), except AC 9.7 and 9.9, which run in the browser: tests/e2e/story-9.spec.js. */
beforeEach(function () {
    $this->travelTo('2026-12-28 10:00:00');
    $this->storeUser = Accounts::member('owner@alnoor.test', 'store');
    $this->store = Cart::storeRow($this->storeUser);
    [$this->supplierUser, $this->supplier] = Browse::supplier('شركة المجد للتوزيع');
    $this->session = Orders::session($this->storeUser);
    $this->status = fn (string $status, array $more = []) => ['reference' => 'SL-20261228-000031', 'order_id' => 31, 'status' => $status] + $more;
});

test('ac_9_1', function () {
    $at = fn (int $minutes) => now()->subMinutes($minutes);
    $third = Notices::stored($this->storeUser, at: $at(30));
    $newest = Notices::stored($this->storeUser, at: $at(1));
    $oldest = Notices::stored($this->storeUser, at: $at(90), read: true);
    $second = Notices::stored($this->storeUser, at: $at(2), read: true);
    $fourth = Notices::stored($this->storeUser, at: $at(60));
    Notices::stored($this->supplierUser, at: $at(5));

    $list = Notices::get($this->session)->assertOk()->json();

    expect(array_column($list['items'], 'id'))->toBe([$newest, $second, $third, $fourth, $oldest])
        ->and(array_column($list['items'], 'is_read'))->toBe([false, true, false, false, true])
        ->and($list['unread_count'])->toBe(3)
        ->and($list['total'])->toBe(5);
});

test('ac_9_1_same_second_is_ordered_by_id', function () {
    $low = Notices::stored($this->storeUser, id: '019b0000-0000-7000-8000-000000000001');
    $high = Notices::stored($this->storeUser, id: '019b0000-0000-7000-8000-000000000003');
    $middle = Notices::stored($this->storeUser, id: '019b0000-0000-7000-8000-000000000002');

    expect(array_column(Notices::get($this->session)->json('items'), 'id'))->toBe([$high, $middle, $low]);
});

test('ac_9_1_no_notifications', function () {
    $list = Notices::get($this->session)->assertOk()->json();

    expect($list['items'])->toBe([])->and($list['total'])->toBe(0)->and($list['unread_count'])->toBe(0);
});

test('ac_9_2', function () {
    $id = Notices::stored($this->storeUser, at: now()->subHour());
    Notices::stored($this->storeUser);
    expect(Notices::get($this->session, '/unread-count')->assertOk()->json())->toBe(['unread_count' => 2]);

    Notices::read($this->session, $id)->assertOk()->assertJsonPath('code', 'NotificationRead')->assertJsonPath('details.unread_count', 1);
    expect(DB::table('notifications')->where('id', $id)->value('read_at'))->toBe('2026-12-28 10:00:00')
        ->and(Notices::get($this->session, "/{$id}")->json('is_read'))->toBeTrue();

    $before = Notices::snapshot();
    $this->travel(5)->minutes();
    Notices::read($this->session, $id)->assertOk()->assertJsonPath('details.unread_count', 1);

    expect(Notices::snapshot())->toBe($before)
        ->and(Notices::get($this->session, '/unread-count')->json('unread_count'))->toBe(1);
});

test('ac_9_3', function () {
    $foreign = Notices::stored($this->supplierUser);
    $before = Notices::snapshot();

    Notices::get($this->session, "/{$foreign}")->assertStatus(404)->assertJsonPath('code', 'NotFound');
    Notices::read($this->session, $foreign)->assertStatus(404)->assertJsonPath('code', 'NotFound');

    expect(Notices::snapshot())->toBe($before);
});

test('ac_9_4', function () {
    $id = Notices::stored($this->storeUser, 'order.status_changed', ($this->status)('ready'));

    Notices::get($this->session, "/{$id}")->assertOk()->assertJsonPath('order_id', 31)->assertJsonPath('id', $id);
});

test('ac_9_4_a_registration_opens_the_request', function () {
    $admin = Accounts::admin();
    $id = Notices::stored($admin, 'registration.submitted', ['user_id' => 12]);

    Notices::get(Orders::session($admin), "/{$id}")->assertOk()
        ->assertJsonPath('registration_id', 12)->assertJsonPath('order_id', null);
});

test('ac_9_5', function (string $type, ?string $status, array $more, string $arabic, string $english) {
    $id = Notices::stored($this->storeUser, $type, $status === null ? $more : ($this->status)($status, $more));

    foreach (['ar' => $arabic, 'en' => $english] as $language => $text) {
        Notices::get($this->session, "/{$id}", $language)->assertOk()->assertJsonPath('text', $text);
        expect(Notices::get($this->session, '', $language)->json('items.0.text'))->toBe($text);
    }
})->with([
    'new order' => ['order.submitted', null, ['reference' => 'SL-20261228-000031', 'order_id' => 31],
        'وصلك طلب جديد: SL-20261228-000031.', 'You have a new order: SL-20261228-000031.'],
    'confirmed' => ['order.status_changed', 'confirmed', [],
        'أكّد المورّد طلبك SL-20261228-000031.', 'The supplier confirmed your order SL-20261228-000031.'],
    'ready' => ['order.status_changed', 'ready', [],
        'طلبك SL-20261228-000031 جاهز للاستلام.', 'Your order SL-20261228-000031 is ready for pickup.'],
    'completed' => ['order.status_changed', 'completed', [],
        'اكتمل طلبك SL-20261228-000031.', 'Your order SL-20261228-000031 is completed.'],
    'rejected' => ['order.status_changed', 'rejected', ['reason_code' => 'supplier_reason', 'reason' => 'نفد :reference من المخزن'],
        'رفض المورّد طلبك SL-20261228-000031. السبب: نفد :reference من المخزن',
        'The supplier rejected your order SL-20261228-000031. Reason: نفد :reference من المخزن'],
    'expired' => ['order.status_changed', 'cancelled', ['reason_code' => 'expired'],
        'أُلغي الطلب SL-20261228-000031 لأنه لم يُردّ عليه خلال 72 ساعة.',
        'Order SL-20261228-000031 was cancelled because it got no answer within 72 hours.'],
    'registration' => ['registration.submitted', null, ['user_id' => 12],
        'وصل طلب تسجيل جديد بانتظار مراجعتك.', 'A new registration request is waiting for your review.'],
    'a type this version does not know' => ['order.something_new', null, [],
        'لديك إشعار جديد.', 'You have a new notification.'],
]);

test('ac_9_6', function () {
    $reverb = Notices::reverb();
    $rice = Cart::product($this->supplier, Catalog::category('مواد غذائية', 'Groceries'), 'Rice');
    $order = Incoming::order($this->supplier, $this->store, [$rice => 4]);

    Incoming::act(Orders::session($this->supplierUser), $order, 'confirmation')->assertOk();

    $row = DB::table('notifications')->where('notifiable_id', $this->storeUser)->sole();
    expect($reverb->events())->toHaveCount(1);
    $event = $reverb->events()[0];
    expect($event['channels'])->toBe(["private-users.{$this->storeUser}"])
        ->and($event['data']['id'])->toBe($row->id)
        ->and($event['data']['type'])->toBe('order.status_changed')
        ->and($event['data']['order_id'])->toBe($order)
        ->and($event['data']['data'])->toEqual(['reference' => Incoming::reference(1), 'order_id' => $order, 'status' => 'confirmed']);
});

test('ac_9_8', function () {
    Notices::reverb();

    Notices::listen($this->session, "private-users.{$this->supplierUser}")->assertStatus(403)->assertJsonPath('code', 'Forbidden');
    Notices::listen($this->session, "private-users.{$this->storeUser}")->assertOk();
});
