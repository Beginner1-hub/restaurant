<?php
// ============================================================
// app/models/TableModel.php
// ============================================================
declare(strict_types=1);

class TableModel
{
    public static function find(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM restaurant_tables WHERE id=?', [$id]);
    }

    public static function all(): array
    {
        return Database::fetchAll('SELECT * FROM restaurant_tables ORDER BY section,label');
    }

    public static function available(): array
    {
        return Database::fetchAll("SELECT * FROM restaurant_tables WHERE status='available' ORDER BY section,label");
    }

    public static function setStatus(int $id, string $status, ?string $since = null): void
    {
        $allowed = ['available','occupied','reserved','cleaning'];
        if (!in_array($status, $allowed, true)) return;
        Database::query('UPDATE restaurant_tables SET status=?,since=? WHERE id=?', [$status, $since, $id]);
    }
}
