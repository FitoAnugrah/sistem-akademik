<?php

namespace App\Services\Academic;

use App\Models\AuditLog;

class AuditService
{
    /**
     * Record an authoritative audit log entry.
     * Transaction-safe: rolls back atomically if the enclosing transaction aborts.
     *
     * @param string $action Action key (e.g. krs.created, krs.submitted)
     * @param string $entityType Entity class or table name
     * @param string $entityId UUID of the entity
     * @param string|null $actorUserId UUID of the user triggering the action
     * @param array<string, mixed>|null $oldValues
     * @param array<string, mixed>|null $newValues
     * @return AuditLog
     */
    public function log(
        string $action,
        string $entityType,
        string $entityId,
        ?string $actorUserId = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): AuditLog {
        return AuditLog::create([
            'actor_user_id' => $actorUserId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'old_values_json' => $oldValues,
            'new_values_json' => $newValues,
            'created_at' => now(),
        ]);
    }
}
