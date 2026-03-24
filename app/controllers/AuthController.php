<?php
// ============================================================
// app/controllers/AuthController.php
// ============================================================
declare(strict_types=1);

class AuthController
{
    public static function login(string $username, string $password): array
    {
        $username = trim($username);
        if ($username === '' || $password === '')
            return ['success'=>false,'error'=>'Please enter your username and password.'];
        if (strlen($username) > 50 || strlen($password) > 128)
            return ['success'=>false,'error'=>'Invalid credentials.'];

        $user = UserModel::findByUsername($username);
        if (!$user) {
            AuditLogger::log('LOGIN_FAILED', null, 'user', ['username'=>$username]);
            return ['success'=>false,'error'=>'Incorrect username or password.'];
        }
        if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
            $mins = ceil((strtotime($user['locked_until']) - time()) / 60);
            return ['success'=>false,'error'=>"Account locked. Try again in {$mins} minute(s)."];
        }
        if (!$user['is_active'])
            return ['success'=>false,'error'=>'This account has been deactivated.'];

        if (!password_verify($password, $user['password'])) {
            $attempts = (int)$user['failed_attempts'] + 1;
            if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                UserModel::lockAccount($user['id'], date('Y-m-d H:i:s', time() + LOCKOUT_DURATION));
                return ['success'=>false,'error'=>'Too many failed attempts. Account locked for 15 minutes.'];
            }
            UserModel::incrementFailedAttempts($user['id'], $attempts);
            $left = MAX_LOGIN_ATTEMPTS - $attempts;
            return ['success'=>false,'error'=>"Incorrect username or password. {$left} attempt(s) remaining."];
        }

        session_regenerate_id(true);
        $_SESSION['user_id']        = $user['id'];
        $_SESSION['user_name']      = $user['name'];
        $_SESSION['role']           = $user['role'];
        $_SESSION['_last_activity'] = time();
        UserModel::resetFailedAttempts($user['id']);
        CsrfMiddleware::generate();
        AuditLogger::log('LOGIN_SUCCESS', $user['id'], 'user');

        $homes = ['Admin'=>'dashboard','Waiter'=>'waiter','Cashier'=>'billing','Kitchen'=>'kitchen'];
        return ['success'=>true,'redirect'=>'/views/pages/' . ($homes[$user['role']] ?? 'dashboard') . '.php'];
    }
}
