<?php
// ============================================================
// app/models/OrderModel.php
// ============================================================
declare(strict_types=1);

class OrderModel
{
    public static function find(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT o.*,rt.label AS table_label,u.name AS waiter_name
             FROM orders o
             JOIN restaurant_tables rt ON rt.id=o.table_id
             JOIN users u ON u.id=o.waiter_id
             WHERE o.id=?', [$id]);
    }

    public static function active(): array
    {
        return Database::fetchAll(
            "SELECT o.*,rt.label AS table_label,u.name AS waiter_name
             FROM orders o
             JOIN restaurant_tables rt ON rt.id=o.table_id
             JOIN users u ON u.id=o.waiter_id
             WHERE o.paid=0 AND o.status != 'cancelled'
             ORDER BY o.created_at ASC");
    }

    public static function byStatus(string $status): array
    {
        return Database::fetchAll(
            'SELECT o.*,rt.label AS table_label,u.name AS waiter_name
             FROM orders o
             JOIN restaurant_tables rt ON rt.id=o.table_id
             JOIN users u ON u.id=o.waiter_id
             WHERE o.status=? AND o.paid=0 ORDER BY o.created_at ASC', [$status]);
    }

    public static function byWaiter(int $waiterId): array
    {
        return Database::fetchAll(
            "SELECT o.*,rt.label AS table_label
             FROM orders o JOIN restaurant_tables rt ON rt.id=o.table_id
             WHERE o.waiter_id=? AND o.paid=0 AND o.status != 'cancelled'
             ORDER BY o.created_at ASC", [$waiterId]);
    }

    public static function items(int $orderId): array
    {
        return Database::fetchAll(
            'SELECT oi.*,m.name,m.description,mc.name AS category
             FROM order_items oi
             JOIN menu_items m ON m.id=oi.menu_item_id
             JOIN menu_categories mc ON mc.id=m.category_id
             WHERE oi.order_id=? AND oi.voided=0', [$orderId]);
    }

    public static function readyCountForWaiter(int $waiterId): int
    {
        return (int)Database::fetchColumn(
            "SELECT COUNT(*) FROM orders WHERE waiter_id=? AND status='ready' AND paid=0", [$waiterId]);
    }

    public static function pollData(int $waiterId): array
    {
        return Database::fetchAll(
            "SELECT o.id,o.table_id,rt.label AS table_label,o.status,o.created_at,o.total,
                    GROUP_CONCAT(m.name ORDER BY oi.id SEPARATOR ', ') AS items_summary
             FROM orders o
             JOIN restaurant_tables rt ON rt.id=o.table_id
             LEFT JOIN order_items oi ON oi.order_id=o.id
             LEFT JOIN menu_items m ON m.id=oi.menu_item_id
             WHERE o.waiter_id=? AND o.paid=0 AND o.status != 'cancelled'
             GROUP BY o.id ORDER BY o.created_at ASC", [$waiterId]);
    }

    public static function statusCounts(): array
    {
        $rows = Database::fetchAll(
            "SELECT status,COUNT(*) AS cnt FROM orders WHERE paid=0 AND status != 'cancelled' GROUP BY status");
        $counts = ['pending'=>0,'preparing'=>0,'ready'=>0,'served'=>0];
        foreach ($rows as $r) { $counts[$r['status']] = (int)$r['cnt']; }
        return $counts;
    }
}
