<?php

namespace App\Infrastructure\Identity\Queries;

use App\Domain\Identity\AccountStatus;
use App\Domain\Shared\Text;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

/**
 * Story 11: the approved supplier and store accounts, by business name then user id, 50 a page. Email and phone are
 * not read here; they are only in the details, as in the registration queue of Story 14.
 */
final readonly class ApprovedAccounts
{
    public const int PER_PAGE = 50;

    /** Arabic letters that are often written for one another (spec, Story 12). */
    private const string LETTERS = 'أإآىة';

    private const string SAME_AS = 'ااايه';

    public function __construct(private ConnectionInterface $db) {}

    /** @return array{items: list<array{id: int, role: string, name: string, business_name: string, status: string}>, total: int} */
    public function page(int $page, string $search, ?AccountStatus $status): array
    {
        // PostgreSQL text cannot hold a null character or invalid UTF-8, so no name contains them.
        if (! mb_check_encoding($search, 'UTF-8') || str_contains($search, "\0")) {
            return ['items' => [], 'total' => 0];
        }

        $both = $this->profiles('suppliers')->unionAll($this->profiles('stores'));
        $accounts = $both->newQuery()->fromSub($both, 'accounts')
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status?->value));
        if (! Text::isBlank($search)) {
            // strpos, not LIKE: every character the administrator types is only itself.
            $accounts->whereRaw('strpos(translate(lower(business_name), ?, ?), translate(lower(?), ?, ?)) > 0',
                [self::LETTERS, self::SAME_AS, Text::clean($search), self::LETTERS, self::SAME_AS]);
        }

        $total = (clone $accounts)->count();
        $items = $page < 1 ? [] : $accounts
            ->orderBy('business_name')->orderBy('id')
            ->forPage($page, self::PER_PAGE)
            ->get()
            ->map(fn (object $row) => [
                'id' => (int) $row->id,
                'role' => (string) $row->role,
                'name' => (string) $row->name,
                'business_name' => (string) $row->business_name,
                'status' => (string) $row->status,
            ])
            ->all();

        return ['items' => array_values($items), 'total' => $total];
    }

    private function profiles(string $table): Builder
    {
        return $this->db->table($table)
            ->join('users', 'users.id', '=', "{$table}.user_id")
            ->where("{$table}.approval_status", 'approved')
            ->select(['users.id', 'users.role', 'users.name', "{$table}.business_name", 'users.status']);
    }
}
