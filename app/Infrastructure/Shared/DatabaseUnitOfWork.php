<?php

namespace App\Infrastructure\Shared;

use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;

final readonly class DatabaseUnitOfWork implements UnitOfWork
{
    /** PostgreSQL's code for a transaction it stopped to end a deadlock. */
    private const string DEADLOCK = '40P01';

    public function __construct(private ConnectionInterface $db) {}

    public function run(callable $work): Result
    {
        // Inside an outer transaction a retry cannot help: the deadlock has already ended that transaction too.
        if ($this->db->transactionLevel() > 0) {
            return $this->attempt($work);
        }

        try {
            return $this->attempt($work);
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) !== self::DEADLOCK) {
                throw $exception;
            }

            return $this->attempt($work);
        }
    }

    /**
     * @template T
     * @template E of \BackedEnum
     *
     * @param  callable(): Result<T, E>  $work
     * @return Result<T, E>
     */
    private function attempt(callable $work): Result
    {
        $this->db->beginTransaction();

        try {
            $result = $work();
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }

        if ($result->ok) {
            $this->db->commit();
        } else {
            $this->db->rollBack();
        }

        return $result;
    }
}
