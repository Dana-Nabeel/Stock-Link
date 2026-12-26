<?php

use App\Domain\Catalog\CheckProductAvailability;
use App\Domain\Catalog\Ports\ProductRepository;
use App\Domain\Catalog\Product;
use App\Domain\Ordering\AddToCart;
use App\Domain\Ordering\CartError;
use App\Domain\Ordering\CartLine;
use App\Domain\Ordering\CartProduct;
use App\Domain\Ordering\CartSummary;
use App\Domain\Ordering\ChangeCartLine;
use App\Domain\Ordering\Ports\CartRepository;
use App\Domain\Ordering\Quantity;
use App\Domain\Ordering\RemoveCartLine;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/*
 * Story 5, the cart use cases with in-memory ports: quantity rules, availability, stock, one line per product, the
 * 200-line limit and the totals. HTTP, the database constraints and concurrency are in tests/Feature/Ordering.
 */
final class InMemoryCart implements CartRepository
{
    /** @var array<int, array{store: int, product: int, quantity: int, price: string}> */
    public array $lines = [];

    /** @var array<int, CartProduct> */
    public array $products = [];

    /** @var list<int> */
    public array $locked = [];

    public function lockStore(int $storeUserId): int
    {
        $this->locked[] = $storeUserId;

        return $storeUserId + 100;
    }

    public function product(int $productId): ?CartProduct
    {
        return $this->products[$productId] ?? null;
    }

    public function lineFor(int $storeId, int $productId): ?CartLine
    {
        foreach ($this->lines as $id => $line) {
            if ($line['store'] === $storeId && $line['product'] === $productId) {
                return new CartLine($id, $productId, $line['quantity']);
            }
        }

        return null;
    }

    public function findLine(int $storeId, int $lineId): ?CartLine
    {
        $line = $this->lines[$lineId] ?? null;

        return $line !== null && $line['store'] === $storeId ? new CartLine($lineId, $line['product'], $line['quantity']) : null;
    }

    public function lineCount(int $storeId): int
    {
        return count(array_filter($this->lines, fn (array $line) => $line['store'] === $storeId));
    }

    public function add(int $storeId, int $productId, int $quantity, string $price): void
    {
        $line = $this->lineFor($storeId, $productId);
        if ($line === null) {
            $this->lines[count($this->lines) + 1] = ['store' => $storeId, 'product' => $productId, 'quantity' => $quantity, 'price' => $price];

            return;
        }
        $this->lines[$line->id]['quantity'] += $quantity;
        $this->lines[$line->id]['price'] = $price;
    }

    public function setQuantity(int $lineId, int $quantity): void
    {
        $this->lines[$lineId]['quantity'] = $quantity;
    }

    public function remove(int $lineId): void
    {
        unset($this->lines[$lineId]);
    }

    /** @return array<int, int> product id => quantity of one store user's cart */
    public function quantities(int $storeUserId): array
    {
        $quantities = [];
        foreach ($this->lines as $line) {
            if ($line['store'] === $storeUserId + 100) {
                $quantities[$line['product']] = $line['quantity'];
            }
        }

        return $quantities;
    }
}

/** Only isAvailable() is used by the cart: the product exists, is active and its supplier approved and active. */
final class CartTestProducts implements ProductRepository
{
    /** @var list<int> */
    public array $available = [];

    public function create(int $supplierUserId, array $fields): int
    {
        throw new LogicException('not used');
    }

    public function findOwned(int $supplierUserId, int $productId): ?Product
    {
        throw new LogicException('not used');
    }

    public function update(int $productId, array $fields): void
    {
        throw new LogicException('not used');
    }

    public function deactivate(int $productId): void
    {
        throw new LogicException('not used');
    }

    public function isAvailable(int $productId): bool
    {
        return in_array($productId, $this->available, true);
    }
}

final class CartTestUnitOfWork implements UnitOfWork
{
    public int $runs = 0;

    public function run(callable $work): Result
    {
        $this->runs++;

        return $work();
    }
}

const STORE_USER = 7;

beforeEach(function () {
    $this->cart = new InMemoryCart;
    $this->catalog = new CartTestProducts;
    $this->unitOfWork = new CartTestUnitOfWork;
    $availability = new CheckProductAvailability($this->catalog);
    $this->add = new AddToCart($this->cart, $availability, $this->unitOfWork);
    $this->change = new ChangeCartLine($this->cart, $availability, $this->unitOfWork);
    $this->remove = new RemoveCartLine($this->cart, $this->unitOfWork);
    $this->product = function (int $id, string $price = '10.00', int $stock = 40, bool $available = true): int {
        $this->cart->products[$id] = new CartProduct($id, $price, $stock);
        if ($available) {
            $this->catalog->available[] = $id;
        }

        return $id;
    };
});

/** @return array<string, mixed> a cart line as the read query gives it to the summary */
function summaryLine(int $supplier, string $business, int $id, string $price, int $quantity): array
{
    return ['supplier_id' => $supplier, 'business_name' => $business, 'id' => $id, 'product_id' => $id + 50,
        'name' => "Product {$id}", 'unit' => 'carton', 'price' => $price, 'quantity' => $quantity];
}

test('ac_5_1_summary_groups_lines_by_supplier', function () {
    $summary = CartSummary::of([
        summaryLine(1, 'A', 1, '10.00', 2),
        summaryLine(1, 'A', 2, '5.50', 1),
        summaryLine(2, 'B', 3, '7.00', 3),
    ]);

    expect($summary['groups'])->toHaveCount(2)
        ->and($summary['groups'][0]['supplier'])->toBe(['id' => 1, 'business_name' => 'A'])
        ->and(array_column($summary['groups'][0]['lines'], 'subtotal'))->toBe(['20.00', '5.50'])
        ->and(array_column($summary['groups'], 'subtotal'))->toBe(['25.50', '21.00'])
        ->and($summary['total'])->toBe('46.50')
        ->and($summary['line_count'])->toBe(3)
        ->and(array_keys($summary['groups'][0]['lines'][0]))->toBe(['id', 'product_id', 'name', 'unit', 'price', 'quantity', 'subtotal']);
});

test('ac_5_1_summary_is_exact_in_cents', function () {
    $summary = CartSummary::of([
        summaryLine(1, 'A', 1, '0.10', 3),
        summaryLine(1, 'A', 2, '0.20', 1),
        summaryLine(2, 'B', 3, '99999999.99', 1_000_000),
        summaryLine(3, 'C', 4, '0.05', 7),
    ]);

    expect(array_column($summary['groups'], 'subtotal'))->toBe(['0.50', '99999999990000.00', '0.35'])
        ->and($summary['total'])->toBe('99999999990000.85');
});

test('ac_5_1_empty_cart_totals_zero', function () {
    expect(CartSummary::of([]))->toBe(['groups' => [], 'line_count' => 0, 'total' => '0.00']);
});

test('ac_5_2_same_product_sums_into_one_line', function () {
    $rice = ($this->product)(1);
    expect(($this->add)(STORE_USER, $rice, 3)->ok)->toBeTrue();
    $this->cart->products[$rice] = new CartProduct($rice, '12.00', 40);

    $result = ($this->add)(STORE_USER, $rice, 2);

    expect($result->ok)->toBeTrue()
        ->and($this->cart->quantities(STORE_USER))->toBe([$rice => 5])
        ->and($this->cart->lines[1]['price'])->toBe('12.00')
        ->and($this->cart->locked)->toBe([STORE_USER, STORE_USER]);
});

test('ac_5_3_quantity_reasons', function (mixed $quantity, ?string $reason) {
    expect(Quantity::reason($quantity))->toBe($reason);
})->with([
    'zero' => [0, 'not_positive'],
    'negative' => [-1, 'not_positive'],
    'fraction' => [1.5, 'invalid'],
    'whole float' => [2.0, 'invalid'],
    'text' => ['2', 'invalid'],
    'missing' => [null, 'invalid'],
    'boolean' => [true, 'invalid'],
    'one' => [1, null],
    'the limit' => [1_000_000, null],
    'over the limit' => [1_000_001, 'too_large'],
]);

test('ac_5_3_invalid_quantity_leaves_the_cart_unchanged', function (mixed $quantity, string $reason) {
    $rice = ($this->product)(1);
    ($this->add)(STORE_USER, $rice, 1);

    $added = ($this->add)(STORE_USER, $rice, $quantity);
    $changed = ($this->change)(STORE_USER, 1, $quantity);

    expect($added->error)->toBe(CartError::ValidationFailed)
        ->and($added->details)->toBe(['errors' => ['quantity' => $reason]])
        ->and($changed->error)->toBe(CartError::ValidationFailed)
        ->and($changed->details)->toBe(['errors' => ['quantity' => $reason]])
        ->and($this->cart->quantities(STORE_USER))->toBe([$rice => 1]);
})->with(['zero' => [0, 'not_positive'], 'negative' => [-1, 'not_positive'], 'fraction' => [1.5, 'invalid']]);

test('ac_5_3_product_id_must_be_a_positive_whole_number', function (mixed $productId) {
    $result = ($this->add)(STORE_USER, $productId, 0);

    expect($result->error)->toBe(CartError::ValidationFailed)
        ->and($result->details)->toBe(['errors' => ['product_id' => 'invalid', 'quantity' => 'not_positive']])
        ->and($this->cart->locked)->toBe([]);
})->with(['text' => ['1'], 'zero' => [0], 'negative' => [-3], 'missing' => [null]]);

test('ac_5_4_unavailable_product_is_refused', function () {
    $hidden = ($this->product)(1, available: false);

    $result = ($this->add)(STORE_USER, $hidden, 1);
    $missing = ($this->add)(STORE_USER, 99, 1);

    expect($result->error)->toBe(CartError::ProductUnavailable)
        ->and($missing->error)->toBe(CartError::ProductUnavailable)
        ->and($this->cart->lines)->toBe([]);
});

test('ac_5_5_more_than_the_stock_is_refused', function () {
    $rice = ($this->product)(1, stock: 10);
    ($this->add)(STORE_USER, $rice, 8);

    $result = ($this->add)(STORE_USER, $rice, 3);

    expect($result->error)->toBe(CartError::InsufficientStock)
        ->and($result->details)->toBe(['stock' => 10, 'in_cart' => 8])
        ->and($this->cart->quantities(STORE_USER))->toBe([$rice => 8]);
});

test('ac_5_5_exactly_the_stock_is_allowed', function () {
    $rice = ($this->product)(1, stock: 10);
    ($this->add)(STORE_USER, $rice, 8);

    expect(($this->add)(STORE_USER, $rice, 2)->ok)->toBeTrue()
        ->and($this->cart->quantities(STORE_USER))->toBe([$rice => 10])
        ->and(($this->add)(STORE_USER, ($this->product)(2, stock: 4), 5)->details)->toBe(['stock' => 4, 'in_cart' => 0]);
});

test('ac_5_6_change_sets_the_quantity_within_the_stock', function () {
    $rice = ($this->product)(1, stock: 10);
    ($this->add)(STORE_USER, $rice, 5);

    $lower = ($this->change)(STORE_USER, 1, 2);
    $over = ($this->change)(STORE_USER, 1, 11);
    $exact = ($this->change)(STORE_USER, 1, 10);

    expect($lower->ok)->toBeTrue()
        ->and($over->error)->toBe(CartError::InsufficientStock)
        ->and($over->details)->toBe(['stock' => 10, 'in_cart' => 2])
        ->and($exact->ok)->toBeTrue()
        ->and($this->cart->quantities(STORE_USER))->toBe([$rice => 10]);
});

test('ac_5_6_change_of_an_unavailable_product_is_refused', function () {
    $rice = ($this->product)(1);
    ($this->add)(STORE_USER, $rice, 5);
    $this->catalog->available = [];

    $result = ($this->change)(STORE_USER, 1, 2);

    expect($result->error)->toBe(CartError::ProductUnavailable)
        ->and($this->cart->quantities(STORE_USER))->toBe([$rice => 5]);
});

test('ac_5_7_remove_deletes_one_line', function () {
    ($this->add)(STORE_USER, ($this->product)(1), 1);
    ($this->add)(STORE_USER, ($this->product)(2), 1);

    $result = ($this->remove)(STORE_USER, 1);

    expect($result->ok)->toBeTrue()
        ->and($this->cart->quantities(STORE_USER))->toBe([2 => 1])
        ->and($this->cart->locked)->toBe([STORE_USER, STORE_USER, STORE_USER]);
});

test('ac_5_7_another_stores_line_is_not_found', function () {
    ($this->add)(STORE_USER, ($this->product)(1), 3);

    $changed = ($this->change)(STORE_USER + 1, 1, 1);
    $removed = ($this->remove)(STORE_USER + 1, 1);
    $unknown = ($this->remove)(STORE_USER, 42);

    expect($changed->error)->toBe(CartError::NotFound)
        ->and($removed->error)->toBe(CartError::NotFound)
        ->and($unknown->error)->toBe(CartError::NotFound)
        ->and($this->cart->quantities(STORE_USER))->toBe([1 => 3]);
});

test('ac_5_2_a_cart_holds_at_most_200_lines', function () {
    foreach (range(1, 199) as $id) {
        ($this->add)(STORE_USER, ($this->product)($id), 1);
    }

    $last = ($this->add)(STORE_USER, ($this->product)(200), 1);
    $over = ($this->add)(STORE_USER, ($this->product)(201), 1);
    $existing = ($this->add)(STORE_USER, 5, 1);

    expect($last->ok)->toBeTrue()
        ->and($over->error)->toBe(CartError::ValidationFailed)
        ->and($over->details)->toBe(['errors' => ['cart' => 'cart_full']])
        ->and($existing->ok)->toBeTrue()
        ->and($this->cart->lines)->toHaveCount(200)
        ->and($this->cart->quantities(STORE_USER)[5])->toBe(2)
        ->and(AddToCart::MAX_LINES)->toBe(200);
});

test('ac_5_use_cases_run_in_one_unit_of_work', function () {
    $rice = ($this->product)(1);

    ($this->add)(STORE_USER, $rice, 1);
    ($this->change)(STORE_USER, 1, 2);
    ($this->remove)(STORE_USER, 1);

    expect($this->unitOfWork->runs)->toBe(3);
});
