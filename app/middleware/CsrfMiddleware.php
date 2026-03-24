<?php
// ============================================================
// app/middleware/CsrfMiddleware.php — CSRF token protection
// ============================================================
declare(strict_types=1);

class CsrfMiddleware
{
    private const KEY = '_csrf_token';

    public static function generate(): string
    {
        if (empty($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::KEY];
    }

    public static function validate(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        $submitted = $_POST['_csrf_token'] ?? '';
        $expected  = $_SESSION[self::KEY]  ?? '';
        if (!hash_equals($expected, $submitted)) {
            unset($_SESSION[self::KEY]);
            http_response_code(403);
            die('CSRF token invalid. Please go back and try again.');
        }
        unset($_SESSION[self::KEY]);
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars(self::generate(), ENT_QUOTES) . '">';
    }
}
