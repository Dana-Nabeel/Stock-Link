<?php

use App\Domain\Ordering\CartLine;
use App\Domain\Ordering\CartProduct;
use App\Domain\Ordering\IdempotencyKey;
use App\Domain\Ordering\NewSubmission;
use App\Domain\Ordering\OrderNote;
use App\Domain\Ordering\OrderReference;
use App\Domain\Ordering\PlacedOrder;
use App\Domain\Ordering\Ports\CartRepository;
use App\Domain\Ordering\Ports\SubmissionLimiter;
use App\Domain\Ordering\Ports\SubmissionRepository;
use App\Domain\Ordering\Ports\SupplierNotifier;
use App\Domain\Ordering\Submission;
use App\Domain\Ordering\SubmissionLine;
use App\Domain\Ordering\SubmitCart;
use App\Domain\Ordering\SubmitError;
use App\Domain\Shared\Money;
use App\Domain\Shared\Ports\Clock;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/*
 * Story 6, the submit use case with in-memory ports: the order of its checks, one order per supplier, frozen prices,
 * totals, references, idempotency and cart changes. HTTP, the database and concurrency are in tests/Feature/Ordering.
 */

/** Only lockStore() and remove() are used by a submission. */
final class SubmitTestCart implements CartRepository
{
    /** @var list<int> */
    public array $locked = [];

    /** @var list<int> */
    public array $removed = [];

    public function lockStore(int $storeUserId): int
    {
        $this->locked[] = $storeUserId;

        return $storeUserId + 100;
    }

    public function product(int $productId): ?CartProduct
    {
        throw new LogicException('not used');
    }

    public function lineFor(int $storeId, int $productId): ?CartLine
    {
        throw new LogicException('not used');
    }

    public function findLine(int $storeId, int $lineId): ?CartLine
    {
        throw new LogicException('not used');
    }

    public function lineCount(int $storeId): int
    {
        throw new LogicException('not used');
    }

    public function add(int $storeId, int $productId, int $quantity, string $price): void
    {
        throw new LogicException('not used');
    }

    public function setQuantity(int $lineId, int $quantity): void
    {
        throw new LogicException('not used');
    }

    public function remove(int $lineId): void
    {
        $this->removed[] = $lineId;
    }
}

final class SubmitTestSubmissions implements SubmissionRepository
{
    /** @var list<SubmissionLine> */
    public array $lines = [];

    /** @var array<string, Submission> by "store user:key" */
    public array $stored = [];

    /** @var list<NewSubmission> */
    public array $created = [];

    /** @var array<int, string> line id => refreshed price */
    public array $refreshed = [];

    /** @var list<int> */
    public array $emptied = [];

    /** @var list<array{string, int}> */
    public array $reservations = [];

    /** @var array<string, int> */
    public array $counters = [];

    /** How many lookups still miss, as when another request with the same key has not committed yet. */
    public int $misses = 0;

    public function find(int $storeUserId, string $key): ?Submission
    {
        if ($this->misses > 0) {
            $this->misses--;

            return null;
        }

        return $this->stored["{$storeUserId}:{$key}"] ?? null;
    }

    public function lines(int $storeId): array
    {
        return $storeId === 107 ? $this->lines : [];
    }

    public function refreshPrice(int $lineId, string $price): void
    {
        $this->refreshed[$lineId] = $price;
    }

    public function reserveReferences(string $day, int $count): ?int
    {
        $this->reservations[] = [$day, $count];
        $last = $this->counters[$day] ?? 0;
        if ($last + $count > OrderReference::MAX_PER_DAY) {
            return null;
        }
        $this->counters[$day] = $last + $count;

        return $last + 1;
    }

    public function create(NewSubmission $submission): array
    {
        $this->created[] = $submission;
        $orders = [];
        foreach ($submission->orders as $index => $order) {
            $orders[] = new PlacedOrder($index + 1, $order->supplierId + 500, $order->reference, "Supplier {$order->supplierId}", $order->total);
        }
        $this->stored["{$submission->storeUserId}:{$submission->key}"] = new Submission($submission->noteHash, $orders, true);

        return $orders;
    }

    public function emptyCart(int $storeId): void
    {
        $this->emptied[] = $storeId;
        $this->lines = [];
    }
}

final class SubmitTestLimiter implements SubmissionLimiter
{
    public int $counted = 0;

    public ?int $wait = null;

    public function secondsToWait(int $storeUserId): ?int
    {
        $this->counted++;

        return $this->wait;
    }
}

final class SubmitTestNotifier implements SupplierNotifier
{
    /** @var list<PlacedOrder> */
    public array $told = [];

    public function orderSubmitted(PlacedOrder $order): void
    {
        $this->told[] = $order;
    }
}

/** Remembers whether each run would be committed: a run whose result is an error is rolled back. */
final class SubmitTestUnitOfWork implements UnitOfWork
{
    /** @var list<bool> */
    public array $committed = [];

    public function run(callable $work): Result
    {
        $result = $work();
        $this->committed[] = $result->ok;

        return $result;
    }
}

final class SubmitTestClock implements Clock
{
    public string $now = '2026-12-27 10:00:00';

    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable($this->now, new DateTimeZone('UTC'));
    }
}

const SUBMITTING_USER = 7;
const SUBMIT_KEY = 'submit-key-0001';

function submissionLine(int $id, int $supplier, int $quantity = 1, string $seen = '10.00', ?string $price = null,
    int $stock = 40, bool $available = true): SubmissionLine
{
    return new SubmissionLine($id, $id + 50, $supplier, "Product {$id}", $quantity, $seen, $price ?? $seen, $stock, $available);
}

beforeEach(function () {
    $this->cart = new SubmitTestCart;
    $this->submissions = new SubmitTestSubmissions;
    $this->limiter = new SubmitTestLimiter;
    $this->notifier = new SubmitTestNotifier;
    $this->unitOfWork = new SubmitTestUnitOfWork;
    $this->clock = new SubmitTestClock;
    $this->submit = new SubmitCart($this->cart, $this->submissions, $this->limiter, $this->notifier, $this->clock, $this->unitOfWork);
});

test('ac_6_1_one_order_per_supplier_with_its_own_lines', function () {
    $this->submissions->lines = [submissionLine(1, 9, 2), submissionLine(2, 4, 3, '7.00'), submissionLine(3, 9, 1, '5.50')];

    $result = ($this->submit)(SUBMITTING_USER, SUBMIT_KEY, ' after 10 am ');

    $created = $this->submissions->created[0];
    expect($result->ok)->toBeTrue()
        ->and($result->value->replayed)->toBeFalse()
        ->and(array_column($result->value->orders, 'reference'))->toBe(['SL-20261227-000001', 'SL-20261227-000002'])
        ->and($this->submissions->created)->toHaveCount(1)
        ->and([$created->storeId, $created->storeUserId, $created->key, $created->note])->toBe([107, 7, SUBMIT_KEY, 'after 10 am'])
        ->and($created->noteHash)->toBe(hash('sha256', 'after 10 am'))
        ->and($created->at)->toEqual($this->clock->now())
        ->and(array_column($created->orders, 'supplierId'))->toBe([4, 9])
        ->and(array_column($created->orders, 'total'))->toBe(['21.00', '25.50'])
        ->and(array_column($created->orders[0]->lines, 'productId'))->toBe([52])
        ->and(array_column($created->orders[1]->lines, 'productId'))->toBe([51, 53])
        ->and(array_column($created->orders[1]->lines, 'quantity'))->toBe([2, 1])
        ->and(array_column($created->orders[1]->lines, 'unitPrice'))->toBe(['10.00', '5.50'])
        ->and(array_column($created->orders[1]->lines, 'subtotal'))->toBe(['20.00', '5.50'])
        ->and($this->unitOfWork->committed)->toBe([true])
        ->and($this->cart->locked)->toBe([SUBMITTING_USER]);
});

test('ac_6_1_a_blank_note_is_stored_as_none', function (mixed $note) {
    $this->submissions->lines = [submissionLine(1, 4)];

    expect(($this->submit)(SUBMITTING_USER, SUBMIT_KEY, $note)->ok)->toBeTrue()
        ->and($this->submissions->created[0]->note)->toBeNull()
        ->and($this->submissions->created[0]->noteHash)->toBe(hash('sha256', ''));
})->with(['missing' => [null], 'empty' => [''], 'spaces' => ['  ']]);

test('ac_6_1_reference_uses_the_gaza_date', function (string $utc, string $day, string $reference) {
    $at = new DateTimeImmutable($utc, new DateTimeZone('UTC'));

    expect(OrderReference::day($at))->toBe($day)
        ->and(OrderReference::of($at, 7))->toBe($reference);
})->with([
    'last minute of the day' => ['2026-12-27 21:59:59', '2026-12-27', 'SL-20261227-000007'],
    'midnight in Gaza' => ['2026-12-27 22:00:00', '2026-12-28', 'SL-20261228-000007'],
]);

test('ac_6_1_reference_has_six_digits', function () {
    $at = new DateTimeImmutable('2026-01-05 10:00:00', new DateTimeZone('UTC'));

    expect(OrderReference::of($at, 1))->toBe('SL-20260105-000001')
        ->and(OrderReference::of($at, 999_999))->toBe('SL-20260105-999999')
        ->and(OrderReference::MAX_PER_DAY)->toBe(999_999);
});

test('ac_6_3_the_cart_is_emptied_and_each_supplier_is_told_once', function () {
    $this->submissions->lines = [submissionLine(1, 4), submissionLine(2, 9)];

    ($this->submit)(SUBMITTING_USER, SUBMIT_KEY, '');

    expect($this->submissions->emptied)->toBe([107])
        ->and(array_column($this->notifier->told, 'supplierUserId'))->toBe([504, 509])
        ->and(array_column($this->notifier->told, 'reference'))->toBe(['SL-20261227-000001', 'SL-20261227-000002']);
});

test('ac_6_4_an_empty_cart_creates_nothing', function () {
    $result = ($this->submit)(SUBMITTING_USER, SUBMIT_KEY, '');

    expect($result->error)->toBe(SubmitError::CartEmpty)
        ->and($this->submissions->created)->toBe([])
        ->and($this->submissions->reservations)->toBe([])
        ->and($this->notifier->told)->toBe([])
        ->and($this->unitOfWork->committed)->toBe([false]);
});

test('ac_6_5_the_same_request_again_returns_the_first_result', function () {
    $this->submissions->lines = [submissionLine(1, 4)];
    $first = ($this->submit)(SUBMITTING_USER, SUBMIT_KEY, 'N');
    $this->submissions->lines = [submissionLine(2, 4)];

    $again = ($this->submit)(SUBMITTING_USER, SUBMIT_KEY, ' N ');

    expect($again->ok)->toBeTrue()
        ->and($again->value->replayed)->toBeTrue()
        ->and($again->value->orders)->toEqual($first->value->orders)
        ->and($this->submissions->created)->toHaveCount(1)
        ->and($this->submissions->emptied)->toHaveCount(1)
        ->and($this->notifier->told)->toHaveCount(1)
        ->and($this->limiter->counted)->toBe(1);
});

test('ac_6_6_a_used_key_with_another_note_is_refused', function () {
    $this->submissions->lines = [submissionLine(1, 4)];
    ($this->submit)(SUBMITTING_USER, SUBMIT_KEY, 'N');
    $this->submissions->lines = [submissionLine(2, 4)];

    $result = ($this->submit)(SUBMITTING_USER, SUBMIT_KEY, 'another');

    expect($result->error)->toBe(SubmitError::IdempotencyKeyReused)
        ->and($this->submissions->created)->toHaveCount(1)
        ->and($this->submissions->emptied)->toHaveCount(1)
        ->and($this->limiter->counted)->toBe(1);
});

test('ac_6_7_a_request_that_waited_for_the_same_key_returns_its_result', function () {
    $this->submissions->lines = [submissionLine(1, 4)];
    $first = ($this->submit)(SUBMITTING_USER, SUBMIT_KEY, 'N');
    $this->submissions->misses = 1;

    $second = ($this->submit)(SUBMITTING_USER, SUBMIT_KEY, 'N');

    expect($second->value->replayed)->toBeTrue()
        ->and($second->value->orders)->toEqual($first->value->orders)
        ->and($this->submissions->created)->toHaveCount(1);
});

test('ac_6_8_a_missing_key_is_the_first_check', function (?string $key) {
    $this->submissions->lines = [submissionLine(1, 4)];

    $result = ($this->submit)(SUBMITTING_USER, $key, str_repeat('n', 501));

    expect($result->error)->toBe(SubmitError::IdempotencyKeyRequired)
        ->and($this->limiter->counted)->toBe(0)
        ->and($this->unitOfWork->committed)->toBe([]);
})->with(['missing' => [null], 'empty' => ['']]);

test('ac_6_9_a_new_price_is_refreshed_and_reported', function () {
    $this->submissions->lines = [submissionLine(1, 4, 2, '10.00', '12.00'), submissionLine(2, 4)];

    $result = ($this->submit)(SUBMITTING_USER, SUBMIT_KEY, '');

    expect($result->error)->toBe(SubmitError::CartChanged)
        ->and($result->details)->toBe(['changes' => [
            ['line_id' => 1, 'product_id' => 51, 'name' => 'Product 1', 'change' => 'price_changed', 'old_price' => '10.00', 'new_price' => '12.00'],
        ]])
        ->and($this->submissions->refreshed)->toBe([1 => '12.00'])
        ->and($this->cart->removed)->toBe([])
        ->and($this->submissions->created)->toBe([])
        ->and($this->submissions->emptied)->toBe([])
        ->and($this->submissions->reservations)->toBe([])
        ->and($this->notifier->told)->toBe([])
        ->and($this->unitOfWork->committed)->toBe([true]);
});

test('ac_6_10_an_unavailable_line_is_removed_and_reported_once', function () {
    $this->submissions->lines = [submissionLine(1, 4, 5, '10.00', '12.00', stock: 3, available: false), submissionLine(2, 4)];

    $result = ($this->submit)(SUBMITTING_USER, SUBMIT_KEY, '');

    expect($result->error)->toBe(SubmitError::CartChanged)
        ->and($result->details)->toBe(['changes' => [
            ['line_id' => 1, 'product_id' => 51, 'name' => 'Product 1', 'change' => 'unavailable'],
        ]])
        ->and($this->cart->removed)->toBe([1])
        ->and($this->submissions->refreshed)->toBe([])
        ->and($this->submissions->created)->toBe([]);
});

test('ac_6_11_a_line_above_the_stock_is_reported_and_kept', function () {
    $this->submissions->lines = [submissionLine(1, 4, 5, stock: 3), submissionLine(2, 4, 40, stock: 40)];

    $result = ($this->submit)(SUBMITTING_USER, SUBMIT_KEY, '');

    expect($result->error)->toBe(SubmitError::CartChanged)
        ->and($result->details)->toBe(['changes' => [
            ['line_id' => 1, 'product_id' => 51, 'name' => 'Product 1', 'change' => 'insufficient_stock', 'stock' => 3, 'quantity' => 5],
        ]])
        ->and($this->cart->removed)->toBe([])
        ->and($this->submissions->refreshed)->toBe([])
        ->and($this->submissions->created)->toBe([]);
});

test('ac_6_9_every_change_of_the_cart_is_listed', function () {
    $this->submissions->lines = [
        submissionLine(1, 4, available: false),
        submissionLine(2, 4, 5, '10.00', '9.00', stock: 4),
        submissionLine(3, 9),
        submissionLine(4, 9, 2, stock: 1),
    ];

    $changes = ($this->submit)(SUBMITTING_USER, SUBMIT_KEY, '')->details['changes'];

    expect(array_map(fn (array $change) => [$change['line_id'], $change['change']], $changes))->toBe([
        [1, 'unavailable'], [2, 'price_changed'], [2, 'insufficient_stock'], [4, 'insufficient_stock'],
    ]);
});

test('ac_6_11_exactly_the_stock_is_enough', function () {
    $this->submissions->lines = [submissionLine(1, 4, 3, stock: 3)];

    expect(($this->submit)(SUBMITTING_USER, SUBMIT_KEY, '')->ok)->toBeTrue();
});

test('sec_6_key_format', function (string $key, ?string $reason) {
    expect(IdempotencyKey::reason($key))->toBe($reason);
})->with([
    'seven characters' => ['abcdefg', 'invalid'],
    'eight characters' => ['abcdefgh', null],
    'every allowed kind' => ['azAZ09-_', null],
    'one hundred' => [str_repeat('k', 100), null],
    'one hundred and one' => [str_repeat('k', 101), 'invalid'],
    'a space' => ['abcd efgh', 'invalid'],
    'a dot' => ['abcd.efgh', 'invalid'],
    'an Arabic letter' => ['abcdefghس', 'invalid'],
    'a new line at the end' => ["abcdefgh\n", 'invalid'],
    'a new line at the start' => ["\nabcdefgh", 'invalid'],
]);

test('sec_6_note_rules', function (mixed $note, ?string $text, ?string $reason) {
    $read = OrderNote::from($note);

    expect($read->text)->toBe($text)
        ->and($read->reason)->toBe($reason);
})->with([
    'missing' => [null, '', null],
    'five hundred letters' => [str_repeat('م', 500), str_repeat('م', 500), null],
    'spaces around five hundred' => [' '.str_repeat('m', 500).' ', str_repeat('m', 500), null],
    'five hundred and one' => [str_repeat('م', 501), '', 'too_long'],
    'two lines' => ["first\nsecond", "first\nsecond", null],
    'a number' => [12, '', 'invalid'],
    'a list' => [['x'], '', 'invalid'],
    'a null character' => ["a\0b", '', 'invalid'],
]);

test('sec_6_every_invalid_field_is_listed_and_nothing_runs', function () {
    $this->submissions->lines = [submissionLine(1, 4)];

    $both = ($this->submit)(SUBMITTING_USER, 'short', str_repeat('n', 501));
    $note = ($this->submit)(SUBMITTING_USER, SUBMIT_KEY, str_repeat('n', 501));

    expect($both->error)->toBe(SubmitError::ValidationFailed)
        ->and($both->details)->toBe(['errors' => ['idempotency_key' => 'invalid', 'note' => 'too_long']])
        ->and($note->details)->toBe(['errors' => ['note' => 'too_long']])
        ->and($this->limiter->counted)->toBe(0)
        ->and($this->unitOfWork->committed)->toBe([]);
});

test('sec_6_over_the_rate_limit_nothing_runs', function () {
    $this->submissions->lines = [submissionLine(1, 4)];
    $this->limiter->wait = 42;

    $result = ($this->submit)(SUBMITTING_USER, SUBMIT_KEY, '');

    expect($result->error)->toBe(SubmitError::RateLimited)
        ->and($result->details)->toBe(['retry_after' => 42])
        ->and($this->submissions->created)->toBe([])
        ->and($this->unitOfWork->committed)->toBe([]);
});

test('sec_6_the_last_references_of_the_day', function () {
    $this->submissions->counters['2026-12-27'] = 999_997;
    $this->submissions->lines = [submissionLine(1, 4), submissionLine(2, 9)];

    $last = ($this->submit)(SUBMITTING_USER, SUBMIT_KEY, '');
    $this->submissions->lines = [submissionLine(3, 4)];
    $over = ($this->submit)(SUBMITTING_USER, SUBMIT_KEY.'-b', '');

    expect(array_column($last->value->orders, 'reference'))->toBe(['SL-20261227-999998', 'SL-20261227-999999'])
        ->and($over->error)->toBe(SubmitError::ReferenceSequenceExhausted)
        ->and($this->submissions->reservations)->toBe([['2026-12-27', 2], ['2026-12-27', 1]])
        ->and($this->submissions->created)->toHaveCount(1)
        ->and($this->submissions->emptied)->toHaveCount(1)
        ->and($this->notifier->told)->toHaveCount(2)
        ->and($this->unitOfWork->committed)->toBe([true, false]);
});

test('sec_6_money_is_exact', function () {
    expect(Money::cents('12.50'))->toBe(1250)
        ->and(Money::cents('0.05'))->toBe(5)
        ->and(Money::cents('7'))->toBe(700)
        ->and(Money::cents('99999999.99'))->toBe(9_999_999_999)
        ->and(Money::cents('1.239'))->toBe(123)
        ->and(Money::format(10_000))->toBe('100.00')
        ->and(Money::format(5))->toBe('0.05')
        ->and(Money::format(1250))->toBe('12.50')
        ->and(Money::format(0))->toBe('0.00');
});
