<?php
// ============================================================
// app/models/MenuModel.php
// ============================================================
declare(strict_types=1);

class MenuModel
{
    public static function find(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT m.*,mc.name AS category FROM menu_items m
             JOIN menu_categories mc ON mc.id=m.category_id WHERE m.id=?', [$id]);
    }

    public static function all(): array
    {
        return Database::fetchAll(
            'SELECT m.*,mc.name AS category,mc.sort_order FROM menu_items m
             JOIN menu_categories mc ON mc.id=m.category_id
             ORDER BY mc.sort_order,m.name');
    }

    public static function available(): array
    {
        return Database::fetchAll(
            "SELECT m.*,mc.name AS category,mc.sort_order FROM menu_items m
             JOIN menu_categories mc ON mc.id=m.category_id
             WHERE m.available=1 ORDER BY mc.sort_order,m.name");
    }

    public static function groupedByCategory(): array
    {
        $grouped = [];
        foreach (self::available() as $item) {
            $grouped[$item['category']][] = $item;
        }
        return $grouped;
    }

    public static function categories(): array
    {
        return Database::fetchAll('SELECT * FROM menu_categories ORDER BY sort_order');
    }

    public static function create(string $name, string $desc, float $price, int $catId, int $prep = 15): void
    {
        Database::query(
            'INSERT INTO menu_items (category_id,name,description,price,prep_time_mins) VALUES (?,?,?,?,?)',
            [$catId, $name, $desc, $price, $prep]);
    }

    public static function update(int $id, string $name, string $desc, float $price, int $catId): void
    {
        Database::query(
            'UPDATE menu_items SET name=?,description=?,price=?,category_id=? WHERE id=?',
            [$name, $desc, $price, $catId, $id]);
    }

    public static function toggleAvailable(int $id): void
    {
        Database::query('UPDATE menu_items SET available = NOT available WHERE id=?', [$id]);
    }

    public static function delete(int $id): void
    {
        Database::query('DELETE FROM menu_items WHERE id=?', [$id]);
    }
}
