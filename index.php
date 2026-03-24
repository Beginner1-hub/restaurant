<?php
// ============================================================
// index.php — Login page (entry point)
// Place this in your web root (e.g. htdocs/restaurantos/)
// ============================================================
require_once __DIR__ . '/app/bootstrap.php';

// Already logged in → redirect to role home
if (!empty($_SESSION['user_id'])) {
    $homes = ['Admin'=>'dashboard','Waiter'=>'waiter','Cashier'=>'billing','Kitchen'=>'kitchen'];
    $dest  = $homes[$_SESSION['role'] ?? ''] ?? 'dashboard';
    header('Location: /views/pages/' . $dest . '.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = AuthController::login($_POST['username'] ?? '', $_POST['password'] ?? '');
    if ($result['success']) {
        header('Location: ' . $result['redirect']);
        exit;
    }
    $error = $result['error'];
}
$expired = isset($_GET['expired']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars(APP_NAME) ?> — Login</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/public/assets/css/style.css">
</head>
<body class="login-body">
<div class="login-page">
  <div class="login-card">
    <div class="login-logo">Restaurant<span>OS</span></div>
    <div class="login-tagline">Management System</div>

    <?php if ($expired): ?>
      <div class="alert alert-warning">Your session expired. Please log in again.</div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="/index.php" style="text-align:left;margin-top:20px;">
      <?= CsrfMiddleware::field() ?>
      <div class="form-group">
        <label class="form-label">Username</label>
        <input class="form-input" type="text" name="username" required autofocus
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input class="form-input" type="password" name="password" required>
      </div>
      <button type="submit" class="login-btn" style="margin-top:8px;">Sign In →</button>
    </form>

    <div style="margin-top:20px;font-size:11px;color:var(--col-muted);border-top:1px solid var(--col-border);padding-top:14px;">
      Default logins (change after first use):<br>
      admin / waiter / kitchen / cashier — password: <code>password</code>
    </div>
  </div>
</div>
</body>
</html>
