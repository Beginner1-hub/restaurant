<?php
require_once __DIR__ . '/../../app/bootstrap.php';
AuthMiddleware::require('billing');
$pageTitle = 'Billing';

// AJAX discount check
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_GET['action']??'')==='check_discount') {
    header('Content-Type: application/json');
    $r = BillingService::validateDiscount($_GET['code']??'', (float)($_GET['subtotal']??0));
    echo json_encode(['valid'=>$r['valid'],'amount'=>$r['amount'],'error'=>$r['error'],
        'msg'=>$r['valid']?'✓ '.fmt($r['amount']).' discount applied':$r['error']]);
    exit;
}

// Process payment
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['pay'])) {
    CsrfMiddleware::validate();
    $orderId = (int)$_POST['order_id'];
    $method  = $_POST['pay_method'] ?? 'cash';
    $amount  = (float)($_POST['amount_paid'] ?? 0);
    $disc    = trim($_POST['discount_code'] ?? '') ?: null;

    $result = BillingService::processPayment($orderId, $method, $amount, $disc);
    if ($result['success']) {
        $msg = 'Payment processed.';
        if (($result['change']??0) > 0) $msg .= ' Change: '.fmt($result['change']);
        $_SESSION['toast'] = ['msg'=>$msg,'type'=>'success'];
        header('Location: /views/pages/billing.php'); exit;
    }
    $_SESSION['toast'] = ['msg'=>$result['error'],'type'=>'error'];
    header('Location: /views/pages/billing.php?order='.$orderId); exit;
}

$billable    = OrderModel::active();
$viewId      = isset($_GET['order']) ? (int)$_GET['order'] : ($billable[0]['id'] ?? null);
$viewed      = $viewId ? OrderModel::find($viewId) : null;
$viewedItems = $viewed  ? OrderModel::items($viewId) : [];

include __DIR__ . '/../layouts/header.php';
?>

<div class="section-header">
  <div class="section-title">Billing &amp; Payments</div>
</div>

<div class="two-col">
  <!-- Orders list -->
  <div>
    <?php if (empty($billable)): ?>
      <div class="empty-state"><span class="empty-icon">💰</span><p>No pending bills</p></div>
    <?php else: ?>
      <?php foreach ($billable as $o): ?>
      <a href="/views/pages/billing.php?order=<?= $o['id'] ?>" style="display:block;">
        <div class="order-card <?= $viewId==$o['id']?'active-card':'' ?>">
          <div>
            <div class="order-id">#<?= $o['id'] ?> &nbsp;·&nbsp; <?= htmlspecialchars($o['table_label']??'T'.$o['table_id']) ?></div>
            <div class="order-meta"><?= htmlspecialchars($o['waiter_name']??'') ?> &nbsp;·&nbsp; <?= timeAgo($o['created_at']) ?></div>
          </div>
          <div style="text-align:right;">
            <div style="font-weight:700;color:var(--col-primary);"><?= fmt((float)$o['total']) ?></div>
            <span class="badge badge-<?= $o['status'] ?>"><?= $o['status'] ?></span>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Receipt & payment panel -->
  <div class="panel sticky-panel">
    <?php if ($viewed): ?>
      <div class="receipt-header">
        <h2><?= htmlspecialchars(APP_NAME) ?></h2>
        <p>Order #<?= $viewed['id'] ?> &nbsp;·&nbsp; <?= htmlspecialchars($viewed['table_label']??'') ?></p>
        <p><?= date('d/m/Y H:i') ?></p>
        <p>Served by: <?= htmlspecialchars($viewed['waiter_name']??'') ?></p>
      </div>

      <?php foreach ($viewedItems as $item): ?>
      <div class="receipt-item">
        <span><?= $item['qty'] ?>× <?= htmlspecialchars($item['name']) ?>
          <?php if ($item['special_request']??''): ?><small style="color:var(--col-muted);"> (<?= htmlspecialchars($item['special_request']) ?>)</small><?php endif; ?>
        </span>
        <span><?= fmt((float)$item['line_total']) ?></span>
      </div>
      <?php endforeach; ?>

      <div class="receipt-totals" id="totals-section" data-subtotal="<?= $viewed['subtotal'] ?>">
        <div class="receipt-total-row"><span>Subtotal</span><span id="d-sub"><?= fmt((float)$viewed['subtotal']) ?></span></div>
        <div class="receipt-total-row" id="d-disc-row" style="display:none;color:var(--col-success);"><span>Discount</span><span id="d-disc">-£0.00</span></div>
        <div class="receipt-total-row"><span>VAT (20%)</span><span id="d-vat"><?= fmt((float)$viewed['vat']) ?></span></div>
        <div class="receipt-total-row"><span>Service (12.5%)</span><span id="d-svc"><?= fmt((float)$viewed['service_charge']) ?></span></div>
        <div class="receipt-total-row grand-total"><span>TOTAL</span><span id="d-total"><?= fmt((float)$viewed['total']) ?></span></div>
      </div>

      <form method="POST" id="pay-form" style="margin-top:18px;">
        <?= CsrfMiddleware::field() ?>
        <input type="hidden" name="order_id"      value="<?= $viewed['id'] ?>">
        <input type="hidden" name="discount_code" id="disc-hidden" value="">

        <!-- Discount -->
        <div style="display:flex;gap:8px;margin-bottom:10px;">
          <input type="text" id="disc-input" class="form-input" placeholder="Discount code" style="flex:1;text-transform:uppercase;">
          <button type="button" class="btn btn-outline btn-sm" onclick="applyDiscount()">Apply</button>
        </div>
        <div id="disc-msg" style="font-size:12px;min-height:16px;margin-bottom:10px;"></div>

        <!-- Payment method -->
        <div class="form-label" style="margin-bottom:8px;">Payment Method</div>
        <div class="payment-methods">
          <?php foreach (['cash'=>'💵 Cash','card'=>'💳 Card','contactless'=>'📱 Contactless','voucher'=>'🎟 Voucher'] as $v=>$l): ?>
          <div class="pay-option <?= $v==='cash'?'selected':'' ?>" data-method="<?= $v ?>" onclick="selMethod(this)"><?= $l ?></div>
          <?php endforeach; ?>
        </div>
        <input type="hidden" name="pay_method" id="pay-method" value="cash">

        <div class="form-row" style="margin:12px 0;">
          <div class="form-group">
            <label class="form-label">Amount Tendered</label>
            <input type="number" name="amount_paid" id="amt-input" class="form-input" step="0.01" min="0"
                   value="<?= $viewed['total'] ?>" oninput="calcChange()">
          </div>
          <div class="form-group" id="change-col" style="display:none;">
            <label class="form-label">Change Due</label>
            <div id="change-val" style="font-size:22px;font-weight:700;color:var(--col-success);padding:8px 0;">£0.00</div>
          </div>
        </div>

        <button type="submit" name="pay" value="1" class="btn btn-success btn-lg" style="width:100%;margin-bottom:8px;">
          ✓ Process Payment &nbsp;<span id="btn-total"><?= fmt((float)$viewed['total']) ?></span>
        </button>
        <button type="button" class="btn btn-outline" style="width:100%;" onclick="window.print()">🖨️ Print Receipt</button>
      </form>

    <?php else: ?>
      <div class="empty-state"><span class="empty-icon">💰</span><p>Select an order to generate a bill</p></div>
    <?php endif; ?>
  </div>
</div>

<?php if ($viewed): ?>
<script>
const baseSub   = <?= (float)$viewed['subtotal'] ?>;
let   curTotal  = <?= (float)$viewed['total'] ?>;
let   discAmt   = 0;

document.querySelector('[data-method="cash"]')?.classList.add('selected');

function selMethod(el) {
  document.querySelectorAll('.pay-option').forEach(e=>e.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('pay-method').value = el.dataset.method;
  const isCash = el.dataset.method === 'cash';
  document.getElementById('change-col').style.display = isCash ? '' : 'none';
  if (isCash) calcChange();
}

function calcChange() {
  const t = parseFloat(document.getElementById('amt-input').value)||0;
  const c = t - curTotal;
  const el = document.getElementById('change-val');
  el.textContent = (c>=0?'£':'-£') + Math.abs(c).toFixed(2);
  el.style.color = c>=0 ? 'var(--col-success)' : 'var(--col-danger)';
}

async function applyDiscount() {
  const code = document.getElementById('disc-input').value.trim().toUpperCase();
  const msg  = document.getElementById('disc-msg');
  if (!code) return;
  msg.textContent = '…';
  const r = await fetch(`billing.php?action=check_discount&code=${encodeURIComponent(code)}&subtotal=${baseSub}`,
    {headers:{'X-Requested-With':'XMLHttpRequest'}});
  const d = await r.json();
  msg.textContent = d.msg;
  msg.style.color = d.valid ? 'var(--col-success)' : 'var(--col-danger)';
  if (d.valid) {
    discAmt = d.amount;
    document.getElementById('disc-hidden').value = code;
    document.getElementById('d-disc-row').style.display = '';
    document.getElementById('d-disc').textContent = '-£'+discAmt.toFixed(2);
    const ns=Math.max(0,baseSub-discAmt), vat=Math.round(ns*.2*100)/100, svc=Math.round(ns*.125*100)/100;
    curTotal = Math.round((ns+vat+svc)*100)/100;
    document.getElementById('d-sub').textContent   = '£'+ns.toFixed(2);
    document.getElementById('d-vat').textContent   = '£'+vat.toFixed(2);
    document.getElementById('d-svc').textContent   = '£'+svc.toFixed(2);
    document.getElementById('d-total').textContent = '£'+curTotal.toFixed(2);
    document.getElementById('btn-total').textContent='£'+curTotal.toFixed(2);
    document.getElementById('amt-input').value = curTotal.toFixed(2);
    calcChange();
  }
}
</script>
<?php endif; ?>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
