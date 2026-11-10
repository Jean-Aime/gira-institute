<?php

declare(strict_types=1);

namespace Gira\Core;

/** Append-only audit trail for sensitive administrative actions. */
final class Audit
{
    public static function log(
        ?int $userId,
        string $action,
        string $entityType,
        int|string|null $entityId = null,
        array $meta = []
    ): void {
        try {
            Database::insert('activity_logs', [
                'user_id' => $userId,
                'action' => mb_substr($action, 0, 100),
                'entity_type' => mb_substr($entityType, 0, 60),
                'entity_id' => $entityId === null ? null : (int) $entityId,
                'meta' => $meta === [] ? null : json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'ip_address' => Request::ip(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            } catch (\Throwable $e) {
            error_log('Audit log failed: ' . $e->getMessage());
        }
    }

    /** @return list<array<string,mixed>> */
    public static function recent(int $limit = 20): array
    {
        return Database::all(
            'SELECT a.id, a.action, a.entity_type, a.entity_id, a.created_at,
                    COALESCE(u.full_name, u.username, "System") AS actor
             FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.id DESC LIMIT ' . max(1, min(200, $limit))
        );
    }
}
