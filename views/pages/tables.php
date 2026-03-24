<?php
require_once __DIR__ . '/../../app/bootstrap.php';
AuthMiddleware::require('tables');
$pageTitle = 'Tables';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    CsrfMiddleware::validate();
    if (isset($_POST['set_status'])) {
        TableModel::setStatus((int)$_POST['table_id'], $_POST['status'], $_POST['status']==='occupied'?date('Y-m-d H:i:s'):null);
        $_SESSION['toast']=['msg'=>'Table status updated','type'=>'success'];
    }
    header('Location: /views/pages/tables.php'); exit;
}

$tables = TableModel::all();
$grouped = [];
foreach ($tables as $t) { $grouped[$t['section']][] = $t; }

include __DIR__ . '/../layouts/header.php';
?>

<div class="section-header">
  <div class="section-title">Table Management</div>
  <div style="display:flex;gap:8px;font-size:12px;align-items:center;">
    <span class="badge badge-confirmed">Available</span>
    <span class="badge badge-preparing">Occupied</span>
    <span class="badge badge-pending">Reserved</span>
    <span class="badge badge-served">Cleaning</span>
  </div>
</div>

<?php foreach ($grouped as $section => $tables): ?>
<div style="margin-bottom:28px;">
  <div style="font-size:12px;font-weight:700;color:var(--col-muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:12px;"><?= htmlspecialchars($section) ?></div>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;">
    <?php foreach ($tables as $t):
      $statusClass=['available'=>'tbl-avail','occupied'=>'tbl-occ','reserved'=>'tbl-res','cleaning'=>'tbl-clean'][$t['status']]??'tbl-avail';
    ?>
    <div class="table-card <?= $statusClass ?>">
      <div class="tbl-label"><?= htmlspecialchars($t['label']??'T'.$t['id']) ?></div>
      <div class="tbl-seats"><?= $t['seats'] ?> seats</div>
      <span class="badge badge-<?= $t['status']==='available'?'confirmed':($t['status']==='occupied'?'preparing':($t['status']==='reserved'?'pending':'served')) ?>" style="margin:6px 0;">
        <?= $t['status'] ?>
      </span>
      <?php if ($t['since']): ?>
      <div style="font-size:10px;color:var(--col-muted);"><?= timeAgo($t['since']) ?></div>
      <?php endif; ?>
      <?php if (AuthMiddleware::can('admin') || AuthMiddleware::can('tables')): ?>
      <form method="POST" style="margin-top:8px;">
        <?= CsrfMiddleware::field() ?>
        <input type="hidden" name="table_id" value="<?= $t['id'] ?>">
        <select name="status" class="form-input" style="font-size:11px;padding:4px 6px;" onchange="this.form.submit()">
          <?php foreach (['available','occupied','reserved','cleaning'] as $s): ?>
          <option value="<?= $s ?>" <?= $t['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
        <input type="hidden" name="set_status" value="1">
      </form>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endforeach; ?>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
