<?php
// ============================================================
// app/services/ReportService.php
// ============================================================
declare(strict_types=1);

class ReportService
{
    public static function dashboardStats(): array
    {
        $today = date('Y-m-d');
        return [
            'revenue_today'   => (float)Database::fetchColumn("SELECT COALESCE(SUM(total),0) FROM orders WHERE paid=1 AND DATE(paid_at)=?", [$today]),
            'active_orders'   => (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE paid=0 AND status != 'cancelled'"),
            'tables_occupied' => (int)Database::fetchColumn("SELECT COUNT(*) FROM restaurant_tables WHERE status='occupied'"),
            'bookings_today'  => (int)Database::fetchColumn("SELECT COUNT(*) FROM bookings WHERE date=? AND status='confirmed'", [$today]),
            'orders_today'    => (int)Database::fetchColumn("SELECT COUNT(*) FROM orders WHERE paid=1 AND DATE(paid_at)=?", [$today]),
            'avg_order_today' => (float)Database::fetchColumn("SELECT COALESCE(AVG(total),0) FROM orders WHERE paid=1 AND DATE(paid_at)=?", [$today]),
        ];
    }

    public static function dailyRevenue(int $days = 7): array
    {
        return Database::fetchAll(
            "SELECT DATE(paid_at) AS day, ROUND(SUM(total),2) AS revenue, COUNT(*) AS order_count
             FROM orders WHERE paid=1 AND paid_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
             GROUP BY DATE(paid_at) ORDER BY day ASC", [$days]);
    }

    public static function topItems(int $limit = 5): array
    {
        return Database::fetchAll(
            "SELECT m.name, SUM(oi.qty) AS qty_sold, ROUND(SUM(oi.line_total),2) AS revenue
             FROM order_items oi
             JOIN menu_items m ON m.id=oi.menu_item_id
             JOIN orders o ON o.id=oi.order_id
             WHERE o.paid=1 AND oi.voided=0
             GROUP BY oi.menu_item_id ORDER BY qty_sold DESC LIMIT ?", [$limit]);
    }

    public static function categorySales(): array
    {
        return Database::fetchAll(
            "SELECT mc.name AS category, SUM(oi.qty) AS qty_sold, ROUND(SUM(oi.line_total),2) AS revenue
             FROM order_items oi
             JOIN menu_items m ON m.id=oi.menu_item_id
             JOIN menu_categories mc ON mc.id=m.category_id
             JOIN orders o ON o.id=oi.order_id
             WHERE o.paid=1 AND oi.voided=0
             GROUP BY m.category_id ORDER BY revenue DESC");
    }

    public static function waiterPerformance(): array
    {
        return Database::fetchAll(
            "SELECT u.name AS waiter, COUNT(DISTINCT o.id) AS orders_count,
                    ROUND(SUM(o.total),2) AS total_revenue, ROUND(AVG(o.total),2) AS avg_order
             FROM orders o JOIN users u ON u.id=o.waiter_id
             WHERE o.paid=1 AND o.paid_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY o.waiter_id ORDER BY total_revenue DESC");
    }

    public static function paymentMethods(): array
    {
        return Database::fetchAll(
            "SELECT p.method, COUNT(*) AS cnt, ROUND(SUM(p.amount),2) AS total
             FROM payments p JOIN orders o ON o.id=p.order_id WHERE o.paid=1
             GROUP BY p.method ORDER BY total DESC");
    }

    public static function exportCsv(string $from, string $to): string
    {
        $rows = Database::fetchAll(
            "SELECT o.id, rt.label AS table_label, u.name AS waiter,
                    o.status, o.subtotal, o.discount_amount, o.vat, o.service_charge, o.total,
                    o.created_at, o.paid_at
             FROM orders o
             JOIN restaurant_tables rt ON rt.id=o.table_id
             JOIN users u ON u.id=o.waiter_id
             WHERE o.paid=1 AND DATE(o.paid_at) BETWEEN ? AND ?
             ORDER BY o.paid_at ASC", [$from, $to]);
        if (empty($rows)) return '';
        $out = fopen('php://temp','r+');
        fputcsv($out, array_keys($rows[0]));
        foreach ($rows as $row) fputcsv($out, $row);
        rewind($out);
        return stream_get_contents($out);
    }
}
