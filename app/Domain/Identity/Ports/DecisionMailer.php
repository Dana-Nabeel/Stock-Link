<?php

declare(strict_types=1);

namespace App\Domain\Identity\Ports;

use App\Domain\Identity\Email;

/** Queues the decision emails, sent only after the decision is committed. */
interface DecisionMailer
{
    public function approved(Email $to): void;

    public function rejected(Email $to, string $reason): void;
}
