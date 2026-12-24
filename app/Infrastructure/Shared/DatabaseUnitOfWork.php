<?php

namespace App\Infrastructure\Shared;

use App\Domain\Shared\Ports\UnitOfWork;
use App\Domain\Shared\Result;
use Illuminate\Database\ConnectionInterface;

final readonly class DatabaseUnitOfWork implements UnitOfWork
{
    public function __construct(private ConnectionInterface $db) {}

    public function run(callable $work): Result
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
