<?php

namespace App\Infrastructure\Catalog\Queries;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\Cache;

/**
 * Category reads (Story 12). The active list that every product form loads is cached and cleared after each committed
 * change; the administrator's list, with inactive categories, is read directly.
 */
final readonly class Categories
{
    private const string ACTIVE_KEY = 'catalog.categories.active';

    public function __construct(private ConnectionInterface $db) {}

    /** @return list<array{id: int, name_ar: string, name_en: string}> */
    public function active(): array
    {
        return Cache::rememberForever(self::ACTIVE_KEY, fn () => $this->db->table('categories')
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'name_ar', 'name_en'])
            ->map(fn (object $row) => ['id' => (int) $row->id, 'name_ar' => $row->name_ar, 'name_en' => $row->name_en])
            ->all());
    }

    /** @return list<array{id: int, name_ar: string, name_en: string, is_active: bool}> */
    public function all(): array
    {
        return $this->db->table('categories')
            ->orderBy('id')
            ->get(['id', 'name_ar', 'name_en', 'is_active'])
            ->map(fn (object $row) => [
                'id' => (int) $row->id,
                'name_ar' => $row->name_ar,
                'name_en' => $row->name_en,
                'is_active' => (bool) $row->is_active,
            ])
            ->all();
    }

    public static function forget(): void
    {
        Cache::forget(self::ACTIVE_KEY);
    }
}
