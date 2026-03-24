<?php
require_once __DIR__ . '/../../app/bootstrap.php';
AuthMiddleware::require('analytics');
$pageTitle = 'Analytics';

// CSV export
if (isset($_GET['export']) && AuthMiddleware::can('admin')) {
    $from = $_GET['from'] ?? date('Y-m-01');
    $to   = $_GET['to']   ?? date('Y-m-d');
    $csv  = ReportService::exportCsv($from, $to);
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="orders-'.$from.'-to-'.$to.'.csv"');
    echo $csv; exit;
}

$stats    = ReportService::dashboardStats();
$daily    = ReportService::dailyRevenue(7);
$topItems = ReportService::topItems(8);
$catSales = ReportService::categorySales();
$waiters  = ReportService::waiterPerformance();
$methods  = ReportService::paymentMethods();
$maxSold  = !empty($topItems) ? max(array_column($topItems,'qty_sold')) : 1;

$dayLabels = array_map(fn($d)=>date('D d/m',strtotime($d['day'])),$daily);
$dayData   = array_map(fn($d)=>round((float)$d['revenue'],2),$daily);

$catLabels = array_column($catSales,'category');
$catData   = array_column($catSales,'revenue');

include __DIR__ . '/../layouts/header.php';
?>

<div class="section-header">
  <div class="section-title">Analytics</div>
  <?php if (AuthMiddleware::can('admin')): ?>
  <div style="display:flex;gap:8px;align-items:center;">
    <input type="date" id="exp-from" class="form-input" style="width:140px;" value="<?= date('Y-m-01') ?>">
    <input type="date" id="exp-to"   class="form-input" style="width:140px;" value="<?= date('Y-m-d') ?>">
    <button class="btn btn-outline btn-sm" onclick="doExport()">⬇ Export CSV</button>
  </div>
  <?php endif; ?>
</div>

<!-- KPI row -->
<div class="stats-grid">
  <div class="stat-card" style="--accent:#2563EB"><div class="stat-label">Today's Revenue</div><div class="stat-value"><?= fmt($stats['revenue_today']) ?></div><div class="stat-sub"><?= $stats['orders_today'] ?> orders</div></div>
  <div class="stat-card" style="--accent:#16A34A"><div class="stat-label">Avg Order Value</div><div class="stat-value"><?= fmt($stats['avg_order_today']) ?></div><div class="stat-sub">today</div></div>
  <div class="stat-card" style="--accent:#D97706"><div class="stat-label">Active Orders</div><div class="stat-value"><?= $stats['active_orders'] ?></div><div class="stat-sub">right now</div></div>
  <div class="stat-card" style="--accent:#CA8A04"><div class="stat-label">Tables Occupied</div><div class="stat-value"><?= $stats['tables_occupied'] ?>/12</div><div class="stat-sub">utilisation</div></div>
</div>

<!-- Revenue chart -->
<div class="chart-card" style="margin-bottom:20px;">
  <div class="chart-title">Daily Revenue — Last 7 Days</div>
  <?php if (empty($daily)): ?>
    <p style="color:var(--col-muted);font-size:13px;">No revenue data yet. Data appears here once orders are paid.</p>
  <?php else: ?>
  <canvas id="chart-revenue" height="80"></canvas>
  <?php endif; ?>
</div>

<div class="two-col-equal">
  <!-- Top dishes -->
  <div class="chart-card">
    <div class="chart-title">Most Ordered Dishes</div>
    <?php if (empty($topItems)): ?>
      <p style="color:var(--col-muted);font-size:13px;">No order data yet.</p>
    <?php else: ?>
      <?php foreach ($topItems as $i=>$p): ?>
      <div class="popular-item">
        <div class="pop-rank"><?= $i+1 ?></div>
        <div style="flex:1;">
          <div style="font-size:13px;margin-bottom:4px;"><?= htmlspecialchars($p['name']) ?></div>
          <div class="pop-bar"><div class="pop-fill" style="width:<?= round($p['qty_sold']/$maxSold*100) ?>%"></div></div>
        </div>
        <div class="pop-count"><?= $p['qty_sold'] ?> sold</div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Category split -->
  <div class="chart-card">
    <div class="chart-title">Revenue by Category</div>
    <?php if (empty($catSales)): ?>
      <p style="color:var(--col-muted);font-size:13px;">No data yet.</p>
    <?php else: ?>
    <canvas id="chart-cat" height="220"></canvas>
    <?php endif; ?>
  </div>
</div>

<!-- Waiter performance -->
<?php if (!empty($waiters)): ?>
<div class="chart-card" style="margin-top:20px;">
  <div class="chart-title">Waiter Performance (Last 30 Days)</div>
  <table style="width:100%;border-collapse:collapse;font-size:13px;margin-top:8px;">
    <thead><tr style="border-bottom:2px solid var(--col-border);">
      <th class="th">Waiter</th><th class="th">Orders</th><th class="th">Total Revenue</th><th class="th">Avg Order</th>
    </tr></thead>
    <tbody>
      <?php foreach ($waiters as $w): ?>
      <tr style="border-bottom:1px solid var(--col-border);">
        <td class="td" style="font-weight:600;"><?= htmlspecialchars($w['waiter']) ?></td>
        <td class="td"><?= $w['orders_count'] ?></td>
        <td class="td"><?= fmt((float)$w['total_revenue']) ?></td>
        <td class="td"><?= fmt((float)$w['avg_order']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<!-- Payment methods -->
<?php if (!empty($methods)): ?>
<div class="chart-card" style="margin-top:20px;">
  <div class="chart-title">Payment Methods</div>
  <div style="display:flex;gap:16px;flex-wrap:wrap;margin-top:8px;">
    <?php foreach ($methods as $m): ?>
    <div class="stat-card" style="--accent:var(--col-primary);flex:1;min-width:120px;padding:14px 16px;">
      <div class="stat-label"><?= ucfirst($m['method']) ?></div>
      <div class="stat-value" style="font-size:20px;"><?= fmt((float)$m['total']) ?></div>
      <div class="stat-sub"><?= $m['cnt'] ?> transactions</div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<script>
<?php if (!empty($daily)): ?>
new Chart(document.getElementById('chart-revenue'),{
  type:'line',
  data:{
    labels:<?= json_encode($dayLabels) ?>,
    datasets:[{label:'Revenue',data:<?= json_encode($dayData) ?>,
      fill:true,backgroundColor:'rgba(37,99,235,0.07)',borderColor:'#2563EB',
      tension:0.4,pointBackgroundColor:'#2563EB',pointRadius:5}]
  },
  options:{responsive:true,plugins:{legend:{display:false}},
    scales:{y:{beginAtZero:true,ticks:{callback:v=>'£'+v}},x:{grid:{display:false}}}}
});
<?php endif; ?>

<?php if (!empty($catSales)): ?>
new Chart(document.getElementById('chart-cat'),{
  type:'pie',
  data:{
    labels:<?= json_encode($catLabels) ?>,
    datasets:[{data:<?= json_encode($catData) ?>,
      backgroundColor:['#DBEAFE','#DCFCE7','#FEF9C3','#FFE4E6','#F3E8FF'],
      borderColor:['#2563EB','#16A34A','#CA8A04','#DC2626','#7C3AED'],borderWidth:2}]
  },
  options:{responsive:true,plugins:{legend:{position:'bottom'}}}
});
<?php endif; ?>

function doExport(){
  const f=document.getElementById('exp-from').value;
  const t=document.getElementById('exp-to').value;
  window.location='/views/pages/analytics.php?export=1&from='+f+'&to='+t;
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
