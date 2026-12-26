<?php

namespace App\Infrastructure\Catalog;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\Ports\CategoryRepository;
use App\Infrastructure\Catalog\Queries\Categories;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final readonly class DatabaseCategoryRepository implements CategoryRepository
{
    /** One advisory lock serialises category writes, so the 500 limit and the name check see committed rows only. */
    private const int WRITE_LOCK = 12;

    public function __construct(private ConnectionInterface $db) {}

    public function count(): int
    {
        $this->db->select('select pg_advisory_xact_lock(?)', [self::WRITE_LOCK]);

        return $this->db->table('categories')->count();
    }

    public function find(int $id): ?Category
    {
        $row = $this->db->table('categories')->where('id', $id)->lockForUpdate()->first();

        return $row === null ? null : new Category((int) $row->id, $row->name_ar, $row->name_en, (bool) $row->is_active);
    }

    public function takenName(string $arKey, string $enKey, ?int $exceptId = null): ?string
    {
        $others = fn () => $this->db->table('categories')->when($exceptId !== null, fn ($query) => $query->where('id', '<>', $exceptId));

        return match (true) {
            $others()->where('name_ar_key', $arKey)->exists() => 'name_ar',
            $others()->where('name_en_key', $enKey)->exists() => 'name_en',
            default => null,
        };
    }

    public function create(string $nameAr, string $nameEn, string $arKey, string $enKey): ?int
    {
        try {
            // A savepoint, so a unique violation does not abort the surrounding transaction.
            $id = $this->db->transaction(fn () => $this->db->table('categories')->insertGetId([
                'name_ar' => $nameAr,
                'name_en' => $nameEn,
                'name_ar_key' => $arKey,
                'name_en_key' => $enKey,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        } catch (UniqueConstraintViolationException) {
            return null;
        }
        self::forgetListAfterCommit();

        return (int) $id;
    }

    public function rename(int $id, string $nameAr, string $nameEn, string $arKey, string $enKey): bool
    {
        try {
            $this->db->transaction(fn () => $this->db->table('categories')->where('id', $id)->update([
                'name_ar' => $nameAr,
                'name_en' => $nameEn,
                'name_ar_key' => $arKey,
                'name_en_key' => $enKey,
                'updated_at' => now(),
            ]));
        } catch (UniqueConstraintViolationException) {
            return false;
        }
        self::forgetListAfterCommit();

        return true;
    }

    public function deactivate(int $id): void
    {
        $this->db->table('categories')->where('id', $id)->update(['is_active' => false, 'updated_at' => now()]);
        self::forgetListAfterCommit();
    }

    private static function forgetListAfterCommit(): void
    {
        DB::afterCommit(fn () => Categories::forget());
    }
}
