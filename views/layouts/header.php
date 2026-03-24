<?php
// views/layouts/header.php
$current = basename($_SERVER['PHP_SELF'], '.php');
$role     = AuthMiddleware::role();
$userName = AuthMiddleware::name();
$toast    = $_SESSION['toast'] ?? null;
unset($_SESSION['toast']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= htmlspecialchars(CsrfMiddleware::generate(), ENT_QUOTES) ?>">
<title><?= htmlspecialchars(APP_NAME) ?> — <?= htmlspecialchars($pageTitle ?? '') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/public/assets/css/style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js" defer></script>
<script src="/public/assets/js/app.js" defer></script>
</head>
<body>

<?php if ($toast): ?>
<div id="server-toast" data-msg="<?= htmlspecialchars($toast['msg'],ENT_QUOTES) ?>" data-type="<?= htmlspecialchars($toast['type'],ENT_QUOTES) ?>" style="display:none;"></div>
<?php endif; ?>

<!-- SIDEBAR -->
<div class="sidebar">
  <div class="sidebar-brand">
    <div class="brand-name">Restaurant<span>OS</span></div>
    <div class="brand-sub">v<?= APP_VERSION ?></div>
  </div>

  <div class="role-badge role-<?= htmlspecialchars($role) ?>">
    <span class="role-dot"></span>
    <div>
      <div class="role-name"><?= htmlspecialchars($userName) ?></div>
      <div class="role-label"><?= htmlspecialchars($role) ?></div>
    </div>
  </div>

  <nav>
    <?php if (AuthMiddleware::can('dashboard')): ?>
    <div class="nav-section">Overview</div>
    <a class="nav-item <?= $current==='dashboard'?'active':'' ?>" href="/views/pages/dashboard.php">
      <span class="nav-icon">📊</span> Dashboard
    </a>
    <?php endif; ?>

    <?php if (AuthMiddleware::can('waiter')): ?>
    <div class="nav-section">My Station</div>
    <a class="nav-item <?= $current==='waiter'?'active':'' ?>" href="/views/pages/waiter.php">
      <span class="nav-icon">🍽️</span> Waiter Station
      <span id="nav-ready-badge" class="nav-badge" style="display:none;"></span>
    </a>
    <?php endif; ?>

    <?php if (AuthMiddleware::can('tables') || AuthMiddleware::can('orders') || AuthMiddleware::can('bookings')): ?>
    <div class="nav-section">Operations</div>
    <?php endif; ?>
    <?php if (AuthMiddleware::can('tables')): ?>
    <a class="nav-item <?= $current==='tables'?'active':'' ?>" href="/views/pages/tables.php">
      <span class="nav-icon">🪑</span> Tables
    </a>
    <?php endif; ?>
    <?php if (AuthMiddleware::can('bookings')): ?>
    <a class="nav-item <?= $current==='bookings'?'active':'' ?>" href="/views/pages/bookings.php">
      <span class="nav-icon">📅</span> Bookings
    </a>
    <?php endif; ?>
    <?php if (AuthMiddleware::can('orders')): ?>
    <a class="nav-item <?= $current==='orders'?'active':'' ?>" href="/views/pages/orders.php">
      <span class="nav-icon">📋</span> Orders
    </a>
    <?php endif; ?>

    <?php if (AuthMiddleware::can('kitchen')): ?>
    <div class="nav-section">Kitchen</div>
    <a class="nav-item <?= $current==='kitchen'?'active':'' ?>" href="/views/pages/kitchen.php">
      <span class="nav-icon">🍳</span> Kitchen Queue
    </a>
    <?php endif; ?>

    <?php if (AuthMiddleware::can('billing')||AuthMiddleware::can('menu')||AuthMiddleware::can('analytics')||AuthMiddleware::can('admin')): ?>
    <div class="nav-section">Management</div>
    <?php endif; ?>
    <?php if (AuthMiddleware::can('billing')): ?>
    <a class="nav-item <?= $current==='billing'?'active':'' ?>" href="/views/pages/billing.php">
      <span class="nav-icon">💰</span> Billing
    </a>
    <?php endif; ?>
    <?php if (AuthMiddleware::can('menu')): ?>
    <a class="nav-item <?= $current==='menu'?'active':'' ?>" href="/views/pages/menu.php">
      <span class="nav-icon">📖</span> Menu
    </a>
    <?php endif; ?>
    <?php if (AuthMiddleware::can('analytics')): ?>
    <a class="nav-item <?= $current==='analytics'?'active':'' ?>" href="/views/pages/analytics.php">
      <span class="nav-icon">📈</span> Analytics
    </a>
    <?php endif; ?>
    <?php if (AuthMiddleware::can('admin')): ?>
    <a class="nav-item <?= $current==='admin'?'active':'' ?>" href="/views/pages/admin.php">
      <span class="nav-icon">⚙️</span> Admin
    </a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-footer">
    <a href="/actions/logout.php" class="btn btn-ghost btn-sm" style="width:100%;justify-content:center;">🚪 Logout</a>
  </div>
</div>

<!-- MAIN -->
<div class="main">
  <div class="topbar">
    <div class="topbar-title"><?= htmlspecialchars($pageTitle ?? '') ?></div>
    <div class="topbar-right">
      <div id="clock" class="time-display"></div>
    </div>
  </div>
  <div class="content">
