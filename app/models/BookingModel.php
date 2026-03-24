<?php
// ============================================================
// app/models/BookingModel.php
// ============================================================
declare(strict_types=1);

class BookingModel
{
    public static function all(): array
    {
        return Database::fetchAll(
            'SELECT b.*,rt.label AS table_label,rt.seats FROM bookings b
             JOIN restaurant_tables rt ON rt.id=b.table_id
             ORDER BY b.date ASC,b.time ASC');
    }

    public static function find(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM bookings WHERE id=?', [$id]);
    }

    public static function create(string $name, string $phone, string $date, string $time, int $guests, int $tableId, string $notes): int
    {
        Database::query(
            'INSERT INTO bookings (guest_name,guest_phone,date,time,guests,table_id,notes,created_by) VALUES (?,?,?,?,?,?,?,?)',
            [$name, $phone ?: null, $date, $time, $guests, $tableId, $notes ?: null, AuthMiddleware::userId()]);
        TableModel::setStatus($tableId, 'reserved');
        return Database::lastInsertId();
    }

    public static function cancel(int $id): void
    {
        $b = self::find($id);
        Database::query("UPDATE bookings SET status='cancelled' WHERE id=?", [$id]);
        if ($b) TableModel::setStatus($b['table_id'], 'available');
    }

    public static function complete(int $id): void
    {
        Database::query("UPDATE bookings SET status='completed' WHERE id=?", [$id]);
    }
}
