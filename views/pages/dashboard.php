<?php
require_once __DIR__ . '/../../app/bootstrap.php';
AuthMiddleware::require('dashboard');
$pageTitle = 'Dashboard';

$stats  = ReportService::dashboardStats();
$counts = OrderModel::statusCounts();
$role   = AuthMiddleware::role();
$ready  = OrderModel::byStatus('ready');

include __DIR__ . '/../layouts/header.php';
?>

<!-- Welcome banner -->
<div class="welcome-banner">
  <div>
    <div class="welcome-title">Welcome, <?= htmlspecialchars(AuthMiddleware::name()) ?></div>
    <div class="welcome-sub"><?= date('l, d F Y') ?> &nbsp;·&nbsp; Logged in as <strong><?= htmlspecialchars($role) ?></strong></div>
  </div>
  <?php
  $roleLinks = ['Admin'=>['admin.php','Admin Panel'],'Waiter'=>['waiter.php','Waiter Station'],
                'Cashier'=>['billing.php','Billing'],'Kitchen'=>['kitchen.php','Kitchen Queue']];
  [$href,$label] = $roleLinks[$role] ?? ['dashboard.php','Dashboard'];
  ?>
  <a href="/views/pages/<?= $href ?>" class="btn btn-primary"><?= $label ?> →</a>
</div>

<!-- KPI Cards -->
<div class="stats-grid">
  <div class="stat-card" style="--accent:#2563EB">
    <div class="stat-label">Today's Revenue</div>
    <div class="stat-value"><?= fmt($stats['revenue_today']) ?></div>
    <div class="stat-sub"><?= $stats['orders_today'] ?> orders paid</div>
  </div>
  <div class="stat-card" style="--accent:#D97706">
    <div class="stat-label">Active Orders</div>
    <div class="stat-value"><?= $stats['active_orders'] ?></div>
    <div class="stat-sub">currently open</div>
  </div>
  <div class="stat-card" style="--accent:#16A34A">
    <div class="stat-label">Tables Occupied</div>
    <div class="stat-value"><?= $stats['tables_occupied'] ?>/12</div>
    <div class="stat-sub">table utilisation</div>
  </div>
  <div class="stat-card" style="--accent:#CA8A04">
    <div class="stat-label">Today's Bookings</div>
    <div class="stat-value"><?= $stats['bookings_today'] ?></div>
    <div class="stat-sub">confirmed</div>
  </div>
</div>

<!-- Charts row -->
<div class="two-col-equal">
  <div class="chart-card">
    <div class="chart-title">Order Status Breakdown</div>
    <canvas id="chart-status" height="220"></canvas>
  </div>
  <?php if (AuthMiddleware::can('analytics')): ?>
  <div class="chart-card">
    <div class="chart-title">Quick Actions</div>
    <div style="display:flex;flex-direction:column;gap:10px;margin-top:8px;">
      <a href="/views/pages/orders.php?new=1"  class="btn btn-primary">＋ New Order</a>
      <a href="/views/pages/tables.php"         class="btn btn-outline">🪑 Table Status</a>
      <a href="/views/pages/analytics.php"      class="btn btn-outline">📈 Analytics</a>
      <a href="/views/pages/admin.php"           class="btn btn-outline">⚙️ Admin Panel</a>
    </div>
  </div>
  <?php else: ?>
  <div class="chart-card">
    <div class="chart-title">Quick Actions</div>
    <div style="display:flex;flex-direction:column;gap:10px;margin-top:8px;">
      <?php if (AuthMiddleware::can('waiter')): ?>
      <a href="/views/pages/waiter.php"  class="btn btn-primary">🍽️ Take an Order</a>
      <?php endif; ?>
      <?php if (AuthMiddleware::can('billing')): ?>
      <a href="/views/pages/billing.php" class="btn btn-outline">💰 Go to Billing</a>
      <?php endif; ?>
      <?php if (AuthMiddleware::can('kitchen')): ?>
      <a href="/views/pages/kitchen.php" class="btn btn-success">🍳 Kitchen Queue</a>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- Ready orders alert -->
<?php if (!empty($ready) && in_array($role, ['Admin','Waiter'])): ?>
<div class="ready-banner">
  <span style="font-size:26px;">🔔</span>
  <div>
    <div style="font-weight:700;"><?= count($ready) ?> order<?= count($ready)>1?'s':'' ?> ready to serve</div>
    <div style="font-size:12px;opacity:.85;"><?= implode(', ', array_map(fn($o)=>($o['table_label']??'T'.$o['table_id']).' (#'.$o['id'].')', $ready)) ?></div>
  </div>
  <a href="/views/pages/waiter.php" class="btn btn-outline" style="margin-left:auto;color:#fff;border-color:rgba(255,255,255,.4);">View →</a>
</div>
<?php endif; ?>

<script>
new Chart(document.getElementById('chart-status'), {
  type: 'doughnut',
  data: {
    labels: ['Pending','Preparing','Ready','Served'],
    datasets: [{
      data: [<?= $counts['pending'] ?>,<?= $counts['preparing'] ?>,<?= $counts['ready'] ?>,<?= $counts['served'] ?>],
      backgroundColor: ['#FFF7ED','#EFF6FF','#F0FDF4','#F9FAFB'],
      borderColor:     ['#EA580C','#2563EB','#16A34A','#9CA3AF'],
      borderWidth: 2
    }]
  },
  options: { responsive:true, plugins:{ legend:{ position:'bottom' } }, cutout:'65%' }
});
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
