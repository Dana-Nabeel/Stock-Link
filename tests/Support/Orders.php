<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Symfony\Component\Process\Process;

/** Story 6 helpers: the submit request, the stored orders, and a second database connection for the races. */
final class Orders
{
    public const string BASE = '/api/orders';

    /** @param  array<string, mixed>  $extra */
    public static function submit(?string $session, ?string $key, mixed $note = '', array $extra = []): TestResponse
    {
        Accounts::forgetRequest();
        $test = test()->withCredentials();
        if ($session !== null) {
            $test = $test->withCookie(config('session.cookie'), $session);
        }

        return $test->postJson(self::BASE, ['note' => $note] + $extra,
            Accounts::SPA + ($key === null ? [] : ['Idempotency-Key' => $key]));
    }

    /** @return list<string> the reference numbers of an answer */
    public static function references(TestResponse $response): array
    {
        return array_column($response->json('details.orders'), 'reference');
    }

    /** Every row a submission writes, to prove "nothing is created". */
    public static function counts(): array
    {
        return array_map(fn (string $table) => DB::table($table)->count(), [
            'submissions' => 'order_submissions',
            'orders' => 'orders',
            'items' => 'order_items',
            'changes' => 'order_status_changes',
            'notifications' => 'notifications',
        ]);
    }

    public const array NOTHING = ['submissions' => 0, 'orders' => 0, 'items' => 0, 'changes' => 0, 'notifications' => 0];

    public static function session(int $userId): string
    {
        Accounts::forgetRequest();

        return (string) Accounts::sessionId(Accounts::login((string) DB::table('users')->where('id', $userId)->value('email')));
    }

    /**
     * The forced interleaving of spec 4.0: `$first` runs in an open transaction, a child process starts its own work
     * on another connection and blocks on a lock, the transaction commits, and the child finishes.
     *
     * @param  list<string|int>  $child  arguments of tests/Support/order-child.php
     * @return array{mixed, array<string, mixed>|null, int} the first result, the child's answer, how many were waiting
     */
    public static function interleave(callable $first, array $child): array
    {
        config(['database.connections.pgsql_observer' => config('database.connections.pgsql')]);

        DB::beginTransaction();
        $a = $first();
        $process = new Process([PHP_BINARY, 'tests/Support/order-child.php', ...array_map(strval(...), $child)], base_path(), ['APP_ENV' => 'testing']);
        $process->setTimeout(60);
        $process->start();

        $deadline = microtime(true) + 20;
        $waiting = 0;
        while ($waiting === 0 && microtime(true) < $deadline) {
            $waiting = (int) DB::connection('pgsql_observer')->selectOne(
                "select count(*) as n from pg_stat_activity where datname = current_database() and wait_event_type = 'Lock'"
            )->n;
            usleep(50_000);
        }
        DB::commit();
        $process->wait();

        return [$a, json_decode($process->getOutput(), true), $waiting];
    }
}
