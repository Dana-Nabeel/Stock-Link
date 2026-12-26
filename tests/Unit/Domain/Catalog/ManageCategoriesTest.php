<?php

use App\Domain\Catalog\Category;
use App\Domain\Catalog\CategoryError;
use App\Domain\Catalog\CategoryName;
use App\Domain\Catalog\CreateCategory;
use App\Domain\Catalog\DeactivateCategory;
use App\Domain\Catalog\Ports\CategoryRepository;
use App\Domain\Catalog\RenameCategory;
use App\Domain\Shared\Ports\AuditLog;
use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;

/*
 * Story 12, the category use cases with in-memory ports: name normalisation, the order of checks, the 500 limit and
 * one audit entry per change. HTTP, the unique indexes and races are in tests/Feature/Catalog.
 */
final class FakeCategories implements CategoryRepository
{
    /** @var array<int, array{category: Category, ar: string, en: string}> */
    public array $rows = [];

    public bool $uniqueViolation = false;

    public function count(): int
    {
        return count($this->rows);
    }

    public function find(int $id): ?Category
    {
        return $this->rows[$id]['category'] ?? null;
    }

    public function takenName(string $arKey, string $enKey, ?int $exceptId = null): ?string
    {
        foreach ($this->rows as $id => $row) {
            if ($id === $exceptId) {
                continue;
            }
            if ($row['ar'] === $arKey) {
                return 'name_ar';
            }
            if ($row['en'] === $enKey) {
                return 'name_en';
            }
        }

        return null;
    }

    public function create(string $nameAr, string $nameEn, string $arKey, string $enKey): ?int
    {
        if ($this->uniqueViolation) {
            return null;
        }
        $id = count($this->rows) + 1;
        $this->rows[$id] = ['category' => new Category($id, $nameAr, $nameEn, true), 'ar' => $arKey, 'en' => $enKey];

        return $id;
    }

    public function rename(int $id, string $nameAr, string $nameEn, string $arKey, string $enKey): bool
    {
        if ($this->uniqueViolation) {
            return false;
        }
        $active = $this->rows[$id]['category']->isActive;
        $this->rows[$id] = ['category' => new Category($id, $nameAr, $nameEn, $active), 'ar' => $arKey, 'en' => $enKey];

        return true;
    }

    public function deactivate(int $id): void
    {
        $row = $this->rows[$id];
        $this->rows[$id]['category'] = new Category($id, $row['category']->nameAr, $row['category']->nameEn, false);
    }
}

final class FakeAuditLog implements AuditLog
{
    /** @var list<array{0: ?int, 1: string, 2: string, 3: int, 4: array<string, mixed>, 5: array<string, mixed>}> */
    public array $entries = [];

    public function record(?int $actorId, string $action, string $targetType, int $targetId, array $old, array $new): void
    {
        $this->entries[] = [$actorId, $action, $targetType, $targetId, $old, $new];
    }
}

final class CategoryUnitOfWork implements UnitOfWork
{
    public function run(callable $work): Result
    {
        return $work();
    }
}

beforeEach(function () {
    $this->categories = new FakeCategories;
    $this->audit = new FakeAuditLog;
    $this->create = fn (?string $ar, ?string $en) => (new CreateCategory($this->categories, $this->audit, new CategoryUnitOfWork))(9, $ar, $en);
    $this->rename = fn (int $id, ?string $ar, ?string $en) => (new RenameCategory($this->categories, $this->audit, new CategoryUnitOfWork))(9, $id, $ar, $en);
    $this->deactivate = fn (int $id) => (new DeactivateCategory($this->categories, $this->audit, new CategoryUnitOfWork))(9, $id);
});

test('ac_12_2_names_are_compared_after_normalisation', function (string $input, string $key) {
    expect(CategoryName::key($input))->toBe($key);
})->with([
    'English trimmed and lower-cased' => [' Groceries ', 'groceries'],
    'Arabic taa marbuta' => ['مواد غذائية', 'مواد غذائيه'],
    'Arabic hamza forms' => ['أدوات إنارة آمنة', 'ادوات اناره امنه'],
    'Arabic alif maqsura' => ['حلوى', 'حلوي'],
    'diacritics and tatweel' => ['مَوادّ غـذائية', 'مواد غذائيه'],
]);

test('ac_12_1_create_stores_trimmed_names_active_and_audits', function () {
    $result = ($this->create)('  مواد غذائية ', ' Groceries ');

    expect($result->ok)->toBeTrue()
        ->and($this->categories->find($result->value))->toEqual(new Category($result->value, 'مواد غذائية', 'Groceries', true))
        ->and($this->audit->entries)->toBe([[9, 'category.created', 'category', $result->value, [], ['name_ar' => 'مواد غذائية', 'name_en' => 'Groceries']]]);
});

test('ac_12_2_a_normalised_duplicate_is_taken', function (string $ar, string $en, string $field) {
    ($this->create)('مواد غذائية', 'Groceries');

    $result = ($this->create)($ar, $en);

    expect($result->error)->toBe(CategoryError::CategoryNameTaken)
        ->and($result->details)->toBe(['field' => $field])
        ->and($this->categories->count())->toBe(1)
        ->and($this->audit->entries)->toHaveCount(1);
})->with([
    'English with spaces and case' => ['خضار', ' groceries ', 'name_en'],
    'Arabic with taa marbuta as haa' => ['مواد غذائيه', 'Vegetables', 'name_ar'],
]);

test('ac_12_5_a_blank_or_long_name_is_a_validation_failure', function (?string $ar, ?string $en, array $errors) {
    $result = ($this->create)($ar, $en);

    expect($result->error)->toBe(CategoryError::ValidationFailed)
        ->and($result->details)->toBe(['errors' => $errors])
        ->and($this->categories->count())->toBe(0);
})->with([
    'blank Arabic' => [" \u{200B}ـ ", 'Groceries', ['name_ar' => 'blank']],
    'missing English' => ['مواد غذائية', null, ['name_en' => 'blank']],
    'both blank' => ['', '', ['name_ar' => 'blank', 'name_en' => 'blank']],
    '81 characters' => [str_repeat('م', 81), str_repeat('g', 80), ['name_ar' => 'too_long']],
]);

test('ac_12_5_rename_checks_blank_names_too', function () {
    $id = ($this->create)('مواد غذائية', 'Groceries')->value;

    $result = ($this->rename)($id, 'أغذية', ' ');

    expect($result->error)->toBe(CategoryError::ValidationFailed)
        ->and($result->details)->toBe(['errors' => ['name_en' => 'blank']])
        ->and($this->categories->find($id)->nameAr)->toBe('مواد غذائية');
});

test('sec_12_limit_is_checked_before_creating', function () {
    foreach (range(1, 500) as $i) {
        ($this->create)("فئة {$i}", "Category {$i}");
    }

    $result = ($this->create)('فئة أخرى', 'Another');

    expect($result->error)->toBe(CategoryError::CategoryLimitReached)
        ->and($this->categories->count())->toBe(500);
});

test('sec_12_unique_violation_maps_to_name_taken', function () {
    $this->categories->uniqueViolation = true;

    $result = ($this->create)('مواد غذائية', 'Groceries');

    expect($result->error)->toBe(CategoryError::CategoryNameTaken)
        ->and($this->audit->entries)->toBe([]);
});

test('ac_12_3_rename_keeps_the_id_and_audits_old_and_new_names', function () {
    $id = ($this->create)('مواد غذائية', 'Groceries')->value;

    $result = ($this->rename)($id, 'أغذية', 'Food');

    expect($result->ok)->toBeTrue()
        ->and($this->categories->find($id))->toEqual(new Category($id, 'أغذية', 'Food', true))
        ->and($this->audit->entries[1])->toBe([9, 'category.renamed', 'category', $id,
            ['name_ar' => 'مواد غذائية', 'name_en' => 'Groceries'], ['name_ar' => 'أغذية', 'name_en' => 'Food']]);
});

test('ac_12_3_rename_to_its_own_names_is_allowed_and_writes_no_audit', function () {
    $id = ($this->create)('مواد غذائية', 'Groceries')->value;

    expect(($this->rename)($id, 'مواد غذائيه', 'GROCERIES')->ok)->toBeTrue()
        ->and(($this->rename)($id, 'مواد غذائيه', 'GROCERIES')->ok)->toBeTrue()
        ->and($this->audit->entries)->toHaveCount(2);
});

test('ac_12_2_rename_to_another_categorys_name_is_taken', function () {
    ($this->create)('مواد غذائية', 'Groceries');
    $id = ($this->create)('خضار', 'Vegetables')->value;

    $result = ($this->rename)($id, 'خضار', 'groceries');

    expect($result->error)->toBe(CategoryError::CategoryNameTaken)
        ->and($result->details)->toBe(['field' => 'name_en'])
        ->and($this->categories->find($id)->nameEn)->toBe('Vegetables');
});

test('ac_12_4_deactivate_once_audits_and_again_changes_nothing', function () {
    $id = ($this->create)('مواد غذائية', 'Groceries')->value;

    expect(($this->deactivate)($id)->ok)->toBeTrue()
        ->and(($this->deactivate)($id)->ok)->toBeTrue()
        ->and($this->categories->find($id)->isActive)->toBeFalse()
        ->and(array_column($this->audit->entries, 1))->toBe(['category.created', 'category.deactivated'])
        ->and($this->audit->entries[1][4])->toBe(['is_active' => true])
        ->and($this->audit->entries[1][5])->toBe(['is_active' => false]);
});

test('ac_12_3_unknown_category_is_not_found', function () {
    expect(($this->rename)(404, 'أغذية', 'Food')->error)->toBe(CategoryError::NotFound)
        ->and(($this->deactivate)(404)->error)->toBe(CategoryError::NotFound)
        ->and($this->audit->entries)->toBe([]);
});
