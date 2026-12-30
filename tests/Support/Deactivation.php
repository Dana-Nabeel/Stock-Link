<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Symfony\Component\Process\Process;

/** Story 11 helpers: the administrator's requests, what a deactivation may write, and two-connection races. */
final class Deactivation
{
    public const string BASE = '/api/admin/accounts';

    /** @param  'deactivation'|'reactivation'  $action */
    public static function act(?string $session, int|string $user, string $action = 'deactivation'): TestResponse
    {
        self::newRequest();

        return Reviews::post($session, self::BASE."/{$user}/{$action}");
    }

    /** Logs the user in from one more browser and returns its session id; with the database driver it has a row. */
    public static function browser(int $userId): string
    {
        self::newRequest();

        return Orders::session($userId);
    }

    /** The session row stores the user of the container's guard, which a new PHP process would build again. */
    private static function newRequest(): void
    {
        app()->forgetInstance('auth.driver');
    }

    public static function status(int $user): string
    {
        return (string) DB::table('users')->where('id', $user)->value('status');
    }

    /** Everything a deactivation can write, to prove "nothing changes". */
    public static function snapshot(): array
    {
        return [
            DB::table('users')->orderBy('id')->get(['id', 'status', 'updated_at'])->map(fn ($row) => (array) $row)->all(),
            DB::table('audit_log')->count(),
            Incoming::snapshot(),
        ];
    }

    /**
     * The forced interleaving of spec 4.0: `$first` runs in an open transaction, a child process starts and blocks on
     * a lock, `$then` runs while it waits, the transaction commits, and the child finishes.
     *
     * @param  list<string|int>  $child  a script of tests/Support and its arguments
     * @return array{mixed, array<string, mixed>|null, int} the first result, the child's answer, how many were waiting
     */
    public static function interleave(callable $first, array $child, ?callable $then = null): array
    {
        config(['database.connections.pgsql_observer' => config('database.connections.pgsql')]);

        DB::beginTransaction();
        $a = $first();
        $script = __DIR__.'/'.array_shift($child);
        $process = new Process([PHP_BINARY, $script, ...array_map(strval(...), $child)], base_path(), ['APP_ENV' => 'testing']);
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
        if ($then !== null) {
            $then();
        }
        DB::commit();
        $process->wait();

        return [$a, json_decode($process->getOutput(), true), $waiting];
    }
}
