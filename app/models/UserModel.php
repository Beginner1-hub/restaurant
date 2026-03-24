<?php
// ============================================================
// app/models/UserModel.php
// ============================================================
declare(strict_types=1);

class UserModel
{
    public static function find(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public static function findByUsername(string $u): ?array
    {
        return Database::fetchOne('SELECT * FROM users WHERE username = ? LIMIT 1', [$u]);
    }

    public static function all(): array
    {
        return Database::fetchAll('SELECT id,name,email,role,username,is_active,last_login,created_at FROM users ORDER BY id');
    }

    public static function waiters(): array
    {
        return Database::fetchAll("SELECT id,name FROM users WHERE role IN ('Waiter','Admin') AND is_active=1 ORDER BY name");
    }

    public static function create(string $name, string $role, string $username, string $password, string $email = ''): bool
    {
        try {
            Database::query(
                'INSERT INTO users (name,role,username,password,email) VALUES (?,?,?,?,?)',
                [$name, $role, $username, password_hash($password, PASSWORD_BCRYPT, ['cost'=>BCRYPT_COST]), $email ?: null]
            );
            return true;
        } catch (PDOException) { return false; }
    }

    public static function updatePassword(int $id, string $password): void
    {
        Database::query('UPDATE users SET password=? WHERE id=?',
            [password_hash($password, PASSWORD_BCRYPT, ['cost'=>BCRYPT_COST]), $id]);
    }

    public static function setActive(int $id, bool $active): void
    {
        Database::query('UPDATE users SET is_active=? WHERE id != 1 AND id=?', [(int)$active, $id]);
    }

    public static function delete(int $id): bool
    {
        if ($id === 1) return false;
        Database::query('DELETE FROM users WHERE id=? AND id != 1', [$id]);
        return true;
    }

    public static function incrementFailedAttempts(int $id, int $n): void
    {
        Database::query('UPDATE users SET failed_attempts=? WHERE id=?', [$n, $id]);
    }

    public static function lockAccount(int $id, string $until): void
    {
        Database::query('UPDATE users SET locked_until=?,failed_attempts=? WHERE id=?', [$until, MAX_LOGIN_ATTEMPTS, $id]);
    }

    public static function resetFailedAttempts(int $id): void
    {
        Database::query('UPDATE users SET failed_attempts=0,locked_until=NULL,last_login=NOW() WHERE id=?', [$id]);
    }
}
