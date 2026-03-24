<?php
require_once __DIR__ . '/../../app/bootstrap.php';
AuthMiddleware::require('bookings');
$pageTitle = 'Bookings';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    CsrfMiddleware::validate();
    if (isset($_POST['add_booking'])) {
        $name    = trim($_POST['guest_name']??'');
        $phone   = trim($_POST['guest_phone']??'');
        $date    = $_POST['date']??'';
        $time    = $_POST['time']??'';
        $guests  = (int)($_POST['guests']??2);
        $tableId = (int)($_POST['table_id']??0);
        $notes   = trim($_POST['notes']??'');
        if ($name && $date && $time && $tableId) {
            $id = BookingModel::create($name,$phone,$date,$time,$guests,$tableId,$notes);
            AuditLogger::log('BOOKING_CREATED',null,'booking',['guest'=>$name,'date'=>$date],$id);
            $_SESSION['toast']=['msg'=>"Booking for {$name} on {$date} confirmed",'type'=>'success'];
        } else {
            $_SESSION['toast']=['msg'=>'Please fill all required fields','type'=>'error'];
        }
    } elseif (isset($_POST['cancel_booking'])) {
        BookingModel::cancel((int)$_POST['booking_id']);
        $_SESSION['toast']=['msg'=>'Booking cancelled','type'=>'success'];
    } elseif (isset($_POST['complete_booking'])) {
        BookingModel::complete((int)$_POST['booking_id']);
        $_SESSION['toast']=['msg'=>'Booking marked complete','type'=>'success'];
    }
    header('Location: /views/pages/bookings.php'); exit;
}

$bookings = BookingModel::all();
$tables   = TableModel::available();

include __DIR__ . '/../layouts/header.php';
?>

<div class="section-header">
  <div class="section-title">Bookings</div>
  <button class="btn btn-primary btn-sm" onclick="toggleForm()">＋ New Booking</button>
</div>

<!-- New booking form -->
<div id="booking-form" style="display:none;margin-bottom:24px;">
  <div class="panel">
    <div style="font-weight:700;font-size:16px;margin-bottom:14px;">New Reservation</div>
    <form method="POST">
      <?= CsrfMiddleware::field() ?>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Guest Name *</label>
          <input class="form-input" name="guest_name" required placeholder="Full name">
        </div>
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input class="form-input" name="guest_phone" placeholder="+44…">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Date *</label>
          <input class="form-input" type="date" name="date" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Time *</label>
          <input class="form-input" type="time" name="time" required value="19:00">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Guests *</label>
          <input class="form-input" type="number" name="guests" min="1" max="20" value="2" required>
        </div>
        <div class="form-group">
          <label class="form-label">Table *</label>
          <select class="form-input" name="table_id" required>
            <option value="">— select —</option>
            <?php foreach ($tables as $t): ?>
            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['label']??'T'.$t['id']) ?> (<?= $t['seats'] ?> seats)</option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Notes / Dietary</label>
        <input class="form-input" name="notes" placeholder="Allergies, special requests…">
      </div>
      <div style="display:flex;gap:10px;">
        <button type="submit" name="add_booking" value="1" class="btn btn-primary">Confirm Booking</button>
        <button type="button" class="btn btn-outline" onclick="toggleForm()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Bookings table -->
<?php if (empty($bookings)): ?>
  <div class="empty-state"><span class="empty-icon">📅</span><p>No bookings yet</p></div>
<?php else: ?>
<div class="panel" style="overflow-x:auto;">
  <table style="width:100%;border-collapse:collapse;font-size:13px;">
    <thead>
      <tr style="border-bottom:2px solid var(--col-border);">
        <th class="th">Guest</th><th class="th">Phone</th><th class="th">Date</th>
        <th class="th">Time</th><th class="th">Guests</th><th class="th">Table</th>
        <th class="th">Status</th><th class="th">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($bookings as $b): ?>
      <tr style="border-bottom:1px solid var(--col-border);">
        <td class="td" style="font-weight:600;"><?= htmlspecialchars($b['guest_name']) ?></td>
        <td class="td"><?= htmlspecialchars($b['guest_phone']??'—') ?></td>
        <td class="td"><?= date('D d/m/Y',strtotime($b['date'])) ?></td>
        <td class="td"><?= substr($b['time'],0,5) ?></td>
        <td class="td"><?= $b['guests'] ?></td>
        <td class="td"><?= htmlspecialchars($b['table_label']??'T'.$b['table_id']) ?></td>
        <td class="td"><span class="badge badge-<?= $b['status']==='confirmed'?'confirmed':($b['status']==='cancelled'?'cancelled':'served') ?>"><?= $b['status'] ?></span></td>
        <td class="td">
          <?php if ($b['status']==='confirmed'): ?>
          <form method="POST" style="display:inline;">
            <?= CsrfMiddleware::field() ?>
            <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
            <button type="submit" name="complete_booking" value="1" class="btn btn-outline btn-sm">✓ Complete</button>
            <button type="submit" name="cancel_booking"  value="1" class="btn btn-danger btn-sm" onclick="return confirm('Cancel this booking?')">✕</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<script>
function toggleForm(){const f=document.getElementById('booking-form');f.style.display=f.style.display==='none'?'block':'none';}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
