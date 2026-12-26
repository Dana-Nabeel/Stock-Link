<?php

namespace App\Infrastructure\Shared;

use App\Domain\Shared\Ports\AuditLog;
use App\Domain\Shared\Ports\Clock;
use Illuminate\Database\ConnectionInterface;

final readonly class DatabaseAuditLog implements AuditLog
{
    public function __construct(private ConnectionInterface $db, private Clock $clock) {}

    public function record(?int $actorId, string $action, string $targetType, int $targetId, array $old, array $new): void
    {
        $this->db->table('audit_log')->insert([
            'actor_id' => $actorId,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'old_values' => json_encode((object) $old, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'new_values' => json_encode((object) $new, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'created_at' => $this->clock->now(),
        ]);
    }
}
