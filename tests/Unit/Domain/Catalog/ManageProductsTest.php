<?php

use App\Domain\Catalog\Category;
use App\Domain\Catalog\CheckProductAvailability;
use App\Domain\Catalog\CreateProduct;
use App\Domain\Catalog\DeactivateProduct;
use App\Domain\Catalog\Ports\CategoryRepository;
use App\Domain\Catalog\Ports\ProductRepository;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductError;
use App\Domain\Catalog\ProductFields;
use App\Domain\Catalog\UpdateProduct;
use App\Domain\Shared\Ports\AuditLog;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/*
 * Story 3, the product use cases with in-memory ports: field rules of spec 4.1, the category check, ownership, and one
 * audit entry per price change. HTTP, the database constraints and the routes are in tests/Feature/Catalog.
 */
final class InMemoryProducts implements ProductRepository
{
    /** @var array<int, array{owner: int, product: Product}> */
    public array $rows = [];

    public function create(int $supplierUserId, array $fields): int
    {
        $id = count($this->rows) + 1;
        $this->rows[$id] = ['owner' => $supplierUserId, 'product' => new Product($id, $fields['name'], $fields['category_id'],
            $fields['unit'], $fields['price'], $fields['stock_quantity'], true)];

        return $id;
    }

    public function findOwned(int $supplierUserId, int $productId): ?Product
    {
        $row = $this->rows[$productId] ?? null;

        return $row !== null && $row['owner'] === $supplierUserId ? $row['product'] : null;
    }

    public function update(int $productId, array $fields): void
    {
        $old = $this->rows[$productId]['product'];
        $this->rows[$productId]['product'] = new Product($productId, $fields['name'], $fields['category_id'],
            $fields['unit'], $fields['price'], $fields['stock_quantity'], $old->isActive);
    }

    public function deactivate(int $productId): void
    {
        $old = $this->rows[$productId]['product'];
        $this->rows[$productId]['product'] = new Product($productId, $old->name, $old->categoryId, $old->unit,
            $old->price, $old->stockQuantity, false);
    }

    public function isAvailable(int $productId): bool
    {
        return ($this->rows[$productId]['product'] ?? null)?->isActive === true;
    }
}

/** Only find() is used by the product use cases. */
final class ProductTestCategories implements CategoryRepository
{
    /** @var array<int, Category> */
    public array $rows = [];

    public function count(): int
    {
        return count($this->rows);
    }

    public function find(int $id): ?Category
    {
        return $this->rows[$id] ?? null;
    }

    public function takenName(string $arKey, string $enKey, ?int $exceptId = null): ?string
    {
        return null;
    }

    public function create(string $nameAr, string $nameEn, string $arKey, string $enKey): ?int
    {
        return null;
    }

    public function rename(int $id, string $nameAr, string $nameEn, string $arKey, string $enKey): bool
    {
        return false;
    }

    public function deactivate(int $id): void {}
}

final class ProductTestAudit implements AuditLog
{
    /** @var list<array{0: ?int, 1: string, 2: string, 3: int, 4: array<string, mixed>, 5: array<string, mixed>}> */
    public array $entries = [];

    public function record(?int $actorId, string $action, string $targetType, int $targetId, array $old, array $new): void
    {
        $this->entries[] = [$actorId, $action, $targetType, $targetId, $old, $new];
    }
}

final class ProductTestUnitOfWork implements UnitOfWork
{
    public function run(callable $work): Result
    {
        return $work();
    }
}

const SUPPLIER = 7;
const OTHER_SUPPLIER = 8;

function validProduct(array $changes = []): array
{
    return array_merge(['name' => 'Rice 5 kg', 'category_id' => 1, 'unit' => 'carton', 'price' => '12.50', 'stock_quantity' => 40], $changes);
}

beforeEach(function () {
    $this->products = new InMemoryProducts;
    $this->categories = new ProductTestCategories;
    $this->categories->rows = [1 => new Category(1, 'مواد غذائية', 'Groceries', true), 2 => new Category(2, 'حلويات', 'Sweets', false), 3 => new Category(3, 'مشروبات', 'Beverages', true)];
    $this->audit = new ProductTestAudit;
    $uow = new ProductTestUnitOfWork;
    $this->create = fn (array $input, int $supplier = SUPPLIER) => (new CreateProduct($this->products, $this->categories, $uow))($supplier, $input);
    $this->update = fn (int $id, array $input, int $supplier = SUPPLIER) => (new UpdateProduct($this->products, $this->categories, $this->audit, $uow))($supplier, $id, $input);
    $this->deactivate = fn (int $id, int $supplier = SUPPLIER) => (new DeactivateProduct($this->products, $uow))($supplier, $id);
});

test('ac_3_1_create_stores_a_trimmed_active_product_of_the_supplier', function () {
    $result = ($this->create)(validProduct(['name' => '  Rice 5 kg ', 'unit' => ' carton ', 'price' => 12.5, 'stock_quantity' => '40']));

    expect($result->ok)->toBeTrue()
        ->and($this->products->findOwned(SUPPLIER, $result->value))
        ->toEqual(new Product($result->value, 'Rice 5 kg', 1, 'carton', '12.50', 40, true));
});

test('ac_3_2_every_invalid_field_is_reported_and_nothing_is_created', function () {
    $result = ($this->create)(validProduct(['name' => '  ', 'price' => 0, 'stock_quantity' => -1, 'unit' => str_repeat('u', 31)]));

    expect($result->error)->toBe(ProductError::ValidationFailed)
        ->and($result->details['errors'])->toBe(['name' => 'blank', 'unit' => 'too_long', 'price' => 'not_positive', 'stock_quantity' => 'negative'])
        ->and($this->products->rows)->toBe([]);
});

test('sec_3_price_is_normalised_to_two_decimals', function (mixed $input, string $stored) {
    [$fields, $errors] = ProductFields::check(validProduct(['price' => $input]));

    expect($errors)->toBe([])->and($fields['price'])->toBe($stored);
})->with([
    'string with one decimal' => ['12.5', '12.50'],
    'number with one decimal' => [12.5, '12.50'],
    'whole number' => [40, '40.00'],
    'leading zeros and spaces' => [' 0012.50 ', '12.50'],
    'smallest' => ['0.01', '0.01'],
    'largest' => ['99999999.99', '99999999.99'],
]);

test('sec_3_out_of_range_or_malformed_fields_are_rejected', function (string $field, mixed $input, string $reason) {
    [, $errors] = ProductFields::check(validProduct([$field => $input]));

    expect($errors)->toBe([$field => $reason]);
})->with([
    'price zero' => ['price', '0.00', 'not_positive'],
    'price negative' => ['price', '-3', 'not_positive'],
    'price three decimals' => ['price', '12.345', 'too_many_decimals'],
    'price above the limit' => ['price', '100000000', 'too_large'],
    'price text' => ['price', '12,50', 'invalid'],
    'price missing' => ['price', null, 'blank'],
    'price true' => ['price', true, 'invalid'],
    'stock above the limit' => ['stock_quantity', 1000001, 'too_large'],
    'stock fraction' => ['stock_quantity', 1.5, 'invalid'],
    'stock fraction text' => ['stock_quantity', '1.5', 'invalid'],
    'stock missing' => ['stock_quantity', null, 'blank'],
    'name 151 characters' => ['name', str_repeat('ن', 151), 'too_long'],
    'name not text' => ['name', 5, 'blank'],
    'unit blank' => ['unit', "\u{200B}", 'blank'],
    'category missing' => ['category_id', null, 'blank'],
    'category not a number' => ['category_id', 'abc', 'unavailable'],
]);

test('sec_3_limits_themselves_are_accepted', function () {
    [, $errors] = ProductFields::check(validProduct(['name' => str_repeat('ن', 150), 'unit' => str_repeat('u', 30), 'stock_quantity' => 1000000]));
    [, $zeroStock] = ProductFields::check(validProduct(['stock_quantity' => 0]));

    expect($errors)->toBe([])->and($zeroStock)->toBe([]);
});

test('ac_3_3_a_missing_or_inactive_category_is_rejected_on_create', function (int $category) {
    $result = ($this->create)(validProduct(['category_id' => $category]));

    expect($result->error)->toBe(ProductError::ValidationFailed)
        ->and($result->details['errors'])->toBe(['category_id' => 'unavailable'])
        ->and($this->products->rows)->toBe([]);
})->with(['does not exist' => 99, 'inactive' => 2]);

test('ac_3_3_changing_to_a_missing_or_inactive_category_is_rejected', function (int $category) {
    $id = ($this->create)(validProduct())->value;

    $result = ($this->update)($id, ['category_id' => $category]);

    expect($result->error)->toBe(ProductError::ValidationFailed)
        ->and($result->details['errors'])->toBe(['category_id' => 'unavailable'])
        ->and($this->products->findOwned(SUPPLIER, $id)->categoryId)->toBe(1);
})->with(['does not exist' => 99, 'inactive' => 2]);

test('ac_3_4_price_change_is_saved_and_audited_once', function () {
    $id = ($this->create)(validProduct())->value;

    $result = ($this->update)($id, ['price' => '15.00']);

    expect($result->ok)->toBeTrue()
        ->and($this->products->findOwned(SUPPLIER, $id)->price)->toBe('15.00')
        ->and($this->audit->entries)->toBe([[SUPPLIER, 'product.price_changed', 'product', $id, ['price' => '12.50'], ['price' => '15.00']]]);
});

test('ac_3_4_an_edit_that_keeps_the_price_writes_no_audit_entry', function () {
    $id = ($this->create)(validProduct())->value;

    ($this->update)($id, ['name' => 'Rice 10 kg', 'price' => '12.5', 'category_id' => 3]);

    expect($this->products->findOwned(SUPPLIER, $id))->toEqual(new Product($id, 'Rice 10 kg', 3, 'carton', '12.50', 40, true))
        ->and($this->audit->entries)->toBe([]);
});

test('ac_12_4_a_product_in_a_deactivated_category_can_still_be_edited', function () {
    $id = ($this->create)(validProduct())->value;
    $this->categories->rows[1] = new Category(1, 'مواد غذائية', 'Groceries', false);

    $result = ($this->update)($id, ['price' => '15.00', 'category_id' => 1]);

    expect($result->ok)->toBeTrue()->and($this->products->findOwned(SUPPLIER, $id)->price)->toBe('15.00');
});

test('ac_3_4_an_invalid_edit_changes_nothing', function () {
    $id = ($this->create)(validProduct())->value;

    $result = ($this->update)($id, ['price' => '15.00', 'unit' => '']);

    expect($result->details['errors'])->toBe(['unit' => 'blank'])
        ->and($this->products->findOwned(SUPPLIER, $id)->price)->toBe('12.50')
        ->and($this->audit->entries)->toBe([]);
});

test('ac_3_5_deactivate_keeps_the_product_inactive_and_unavailable', function () {
    $id = ($this->create)(validProduct())->value;

    $first = ($this->deactivate)($id);
    $again = ($this->deactivate)($id);

    expect($first->ok)->toBeTrue()->and($again->ok)->toBeTrue()
        ->and($this->products->findOwned(SUPPLIER, $id)->isActive)->toBeFalse()
        ->and((new CheckProductAvailability($this->products))($id)->error)->toBe(ProductError::ProductUnavailable);
});

test('ac_3_5_an_active_product_is_available', function () {
    $id = ($this->create)(validProduct())->value;

    expect((new CheckProductAvailability($this->products))($id)->ok)->toBeTrue()
        ->and((new CheckProductAvailability($this->products))(999)->error)->toBe(ProductError::ProductUnavailable);
});

test('ac_3_6_another_suppliers_product_is_not_found', function () {
    $id = ($this->create)(validProduct())->value;

    $edit = ($this->update)($id, ['price' => '15.00'], OTHER_SUPPLIER);
    $deactivate = ($this->deactivate)($id, OTHER_SUPPLIER);

    expect($edit->error)->toBe(ProductError::NotFound)
        ->and($deactivate->error)->toBe(ProductError::NotFound)
        ->and($this->products->findOwned(SUPPLIER, $id))->toEqual(new Product($id, 'Rice 5 kg', 1, 'carton', '12.50', 40, true))
        ->and($this->audit->entries)->toBe([]);
});
