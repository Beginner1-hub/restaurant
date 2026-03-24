<?php
// ============================================================
// app/services/AuditLogger.php
// ============================================================
declare(strict_types=1);

class AuditLogger
{
    public static function log(string $action, ?int $userId = null, ?string $entity = null, array $details = [], ?int $entityId = null): void
    {
        if ($userId === null) $userId = $_SESSION['user_id'] ?? null;
        try {
            Database::query(
                'INSERT INTO audit_log (user_id,action,entity_type,entity_id,details,ip_address) VALUES (?,?,?,?,?,?)',
                [$userId, $action, $entity, $entityId,
                 empty($details) ? null : json_encode($details),
                 self::ip()]);
        } catch (Throwable $e) {
            error_log('[AuditLogger] ' . $e->getMessage());
        }
    }

    public static function recent(int $limit = 80): array
    {
        return Database::fetchAll(
            'SELECT al.*,u.name AS user_name FROM audit_log al
             LEFT JOIN users u ON u.id=al.user_id
             ORDER BY al.created_at DESC LIMIT ?', [$limit]);
    }

    private static function ip(): string
    {
        foreach (['HTTP_X_FORWARDED_FOR','HTTP_X_REAL_IP','REMOTE_ADDR'] as $k) {
            $v = $_SERVER[$k] ?? '';
            if ($v) { $ip = trim(explode(',',$v)[0]); if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip; }
        }
        return 'unknown';
    }
}
