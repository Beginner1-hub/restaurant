<?php
// ============================================================
// app/middleware/AuthMiddleware.php — RBAC + session guard
// ============================================================
declare(strict_types=1);

class AuthMiddleware
{
    private const PERMISSIONS = [
        'Admin'   => ['dashboard','tables','bookings','orders','waiter','kitchen','menu','billing','analytics','admin'],
        'Waiter'  => ['dashboard','waiter','tables','orders','billing','bookings'],
        'Cashier' => ['dashboard','orders','billing'],
        'Kitchen' => ['kitchen'],
    ];

    private const ROLE_HOME = [
        'Admin'   => 'dashboard',
        'Waiter'  => 'waiter',
        'Cashier' => 'billing',
        'Kitchen' => 'kitchen',
    ];

    public static function require(string $page): void
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: /index.php'); exit;
        }
        // Idle timeout
        if (isset($_SESSION['_last_activity']) && time() - $_SESSION['_last_activity'] > SESSION_LIFETIME) {
            session_destroy();
            header('Location: /index.php?expired=1'); exit;
        }
        $_SESSION['_last_activity'] = time();

        $role = $_SESSION['role'] ?? '';
        if (!in_array($page, self::PERMISSIONS[$role] ?? [], true)) {
            header('Location: /views/pages/' . self::roleHome() . '.php'); exit;
        }
    }

    public static function can(string $page): bool
    {
        $role = $_SESSION['role'] ?? '';
        return in_array($page, self::PERMISSIONS[$role] ?? [], true);
    }

    public static function roleHome(): string
    {
        return self::ROLE_HOME[$_SESSION['role'] ?? ''] ?? 'dashboard';
    }

    public static function role(): string   { return $_SESSION['role']      ?? ''; }
    public static function userId(): int    { return (int)($_SESSION['user_id']   ?? 0); }
    public static function name(): string   { return $_SESSION['user_name']  ?? ''; }
}
