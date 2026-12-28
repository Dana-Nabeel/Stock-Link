<?php

declare(strict_types=1);

namespace App\Domain\Shared\Ports;

use App\Domain\Shared\Result;

/**
 * Runs a use case in one database transaction and rolls it back when the result is an error. When the database stops
 * the transaction to end a deadlock, the work runs once more from the start (domain invariant 32).
 */
interface UnitOfWork
{
    /**
     * @template T
     * @template E of \BackedEnum
     *
     * @param  callable(): Result<T, E>  $work
     * @return Result<T, E>
     */
    public function run(callable $work): Result;
}
