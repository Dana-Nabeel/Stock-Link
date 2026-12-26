<?php

declare(strict_types=1);

namespace App\Domain\Shared\Ports;

/**
 * One `audit_log` row per audited change (spec 4.1 "Audit records", domain invariant 34), written in the same
 * transaction as the change. Values never hold passwords, tokens or plain email addresses.
 */
interface AuditLog
{
    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function record(?int $actorId, string $action, string $targetType, int $targetId, array $old, array $new): void;
}
