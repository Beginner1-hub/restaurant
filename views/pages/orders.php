<?php
require_once __DIR__ . '/../../app/bootstrap.php';
AuthMiddleware::require('orders');
$pageTitle = 'Orders';

// Place new order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    CsrfMiddleware::validate();
    $cart = json_decode($_POST['cart_json'] ?? '[]', true);
    $items = [];
    foreach ((array)$cart as $entry) {
        $mid = (int)($entry['id']  ?? 0);
        $qty = (int)($entry['qty'] ?? 0);
        if ($mid > 0 && $qty > 0) $items[] = ['menu_id'=>$mid,'qty'=>$qty,'special'=>''];
    }
    $result = OrderController::create(
        (int)$_POST['table_id'],
        AuthMiddleware::userId(),
        $items,
        substr(trim($_POST['notes'] ?? ''), 0, 500)
    );
    if ($result['success']) {
        $_SESSION['toast'] = ['msg'=>"Order #{$result['order_id']} placed successfully",'type'=>'success'];
        header('Location: /views/pages/orders.php?view='.$result['order_id']); exit;
    }
    $_SESSION['toast'] = ['msg'=>$result['error'],'type'=>'error'];
    header('Location: /views/pages/orders.php'); exit;
}

// Update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    CsrfMiddleware::validate();
    $r = OrderController::updateStatus((int)$_POST['order_id'], $_POST['status'] ?? '');
    $_SESSION['toast'] = $r['success']
        ? ['msg'=>"Order #{$_POST['order_id']} updated",'type'=>'success']
        : ['msg'=>$r['error'],'type'=>'error'];
    header('Location: /views/pages/orders.php?view='.(int)$_POST['order_id']); exit;
}

$activeOrders = OrderModel::active();
$viewId       = isset($_GET['view']) ? (int)$_GET['view'] : ($activeOrders[0]['id'] ?? null);
$viewed       = $viewId ? OrderModel::find($viewId) : null;
$viewedItems  = $viewed ? OrderModel::items($viewId) : [];
$menuItems    = MenuModel::available();
$availTables  = TableModel::available();
$waiters      = UserModel::waiters();
$showNew      = isset($_GET['new']);

include __DIR__ . '/../layouts/header.php';
?>

<div class="section-header">
  <div class="section-title">Order Management</div>
  <button class="btn btn-primary btn-sm" onclick="toggleNewForm()">＋ New Order</button>
</div>

<!-- New Order Form -->
<div id="new-order-form" style="<?= $showNew?'':'display:none;' ?>margin-bottom:24px;">
  <div class="panel">
    <div style="font-size:17px;font-weight:700;margin-bottom:16px;">Create New Order</div>
    <form method="POST">
      <?= CsrfMiddleware::field() ?>
      <input type="hidden" name="cart_json" id="cart-json" value="[]">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Table *</label>
          <select class="form-input" name="table_id" id="sel-table">
            <option value="">— select —</option>
            <?php foreach ($availTables as $t): ?>
            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['label'] ?? 'T'.$t['id']) ?> (<?= $t['seats'] ?> seats)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Special Notes</label>
          <input class="form-input" name="notes" placeholder="Allergies, requests…">
        </div>
      </div>

      <!-- Menu picker -->
      <label class="form-label">Menu Items</label>
      <div id="menu-picker" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:8px;margin:8px 0 16px;max-height:340px;overflow-y:auto;">
        <?php foreach ($menuItems as $m): ?>
        <div class="menu-pick-card" data-id="<?= $m['id'] ?>" data-name="<?= htmlspecialchars($m['name']) ?>" data-price="<?= $m['price'] ?>" onclick="addToCart(this)">
          <div class="mpcard-name"><?= htmlspecialchars($m['name']) ?></div>
          <div class="mpcard-meta"><?= htmlspecialchars($m['category']) ?> &nbsp;·&nbsp; <?= fmt((float)$m['price']) ?></div>
          <div class="mpcard-qty" id="qty-<?= $m['id'] ?>">×0</div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Cart summary -->
      <div id="cart-summary" style="background:var(--col-surface2);border-radius:8px;padding:12px;margin-bottom:16px;font-size:13px;color:var(--col-muted);">
        No items added yet
      </div>

      <div style="display:flex;gap:10px;">
        <button type="submit" name="place_order" value="1" class="btn btn-primary">Place Order</button>
        <button type="button" class="btn btn-outline" onclick="toggleNewForm()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Orders list + detail -->
<div class="two-col">
  <div>
    <?php if (empty($activeOrders)): ?>
      <div class="empty-state"><span class="empty-icon">📋</span><p>No active orders</p></div>
    <?php else: ?>
      <?php foreach ($activeOrders as $o): ?>
      <a href="/views/pages/orders.php?view=<?= $o['id'] ?>" style="display:block;">
        <div class="order-card <?= $viewId==$o['id']?'active-card':'' ?>">
          <div>
            <div class="order-id">#<?= $o['id'] ?> &nbsp;·&nbsp; <?= htmlspecialchars($o['table_label']??'T'.$o['table_id']) ?></div>
            <div class="order-meta"><?= htmlspecialchars($o['waiter_name']??'') ?> &nbsp;·&nbsp; <?= timeAgo($o['created_at']) ?></div>
          </div>
          <div style="text-align:right;">
            <span class="badge badge-<?= $o['status'] ?>"><?= $o['status'] ?></span>
            <div style="font-size:13px;font-weight:600;margin-top:4px;"><?= fmt((float)$o['total']) ?></div>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Detail panel -->
  <div class="panel sticky-panel">
    <?php if ($viewed): ?>
      <div style="font-size:18px;font-weight:700;margin-bottom:4px;">Order #<?= $viewed['id'] ?></div>
      <div style="font-size:12px;color:var(--col-muted);">
        <?= htmlspecialchars($viewed['table_label']??'T'.$viewed['table_id']) ?> &nbsp;·&nbsp;
        <?= htmlspecialchars($viewed['waiter_name']??'') ?> &nbsp;·&nbsp;
        <?= timeAgo($viewed['created_at']) ?>
      </div>
      <?php if ($viewed['notes']): ?>
      <div class="notes-box">📝 <?= htmlspecialchars($viewed['notes']) ?></div>
      <?php endif; ?>

      <!-- Status buttons -->
      <form method="POST" style="margin:14px 0;display:flex;gap:6px;flex-wrap:wrap;">
        <?= CsrfMiddleware::field() ?>
        <input type="hidden" name="order_id" value="<?= $viewed['id'] ?>">
        <input type="hidden" name="status"   value="">
        <?php foreach (['pending','preparing','ready','served'] as $s): ?>
        <button type="submit" name="update_status" value="1"
          class="btn btn-sm <?= $viewed['status']===$s?'btn-primary':'btn-outline' ?>"
          onclick="this.form.status.value='<?= $s ?>'">
          <?= ucfirst($s) ?>
        </button>
        <?php endforeach; ?>
      </form>

      <hr class="divider">

      <?php foreach ($viewedItems as $item): ?>
      <div class="item-row">
        <span><span class="item-qty"><?= $item['qty'] ?>×</span> <?= htmlspecialchars($item['name']) ?>
          <?php if ($item['special_request']??''): ?><small style="color:var(--col-muted);"> (<?= htmlspecialchars($item['special_request']) ?>)</small><?php endif; ?>
        </span>
        <span><?= fmt((float)$item['line_total']) ?></span>
      </div>
      <?php endforeach; ?>

      <div class="totals-box">
        <div class="total-row"><span>Subtotal</span><span><?= fmt((float)$viewed['subtotal']) ?></span></div>
        <div class="total-row"><span>VAT (20%)</span><span><?= fmt((float)$viewed['vat']) ?></span></div>
        <div class="total-row"><span>Service (12.5%)</span><span><?= fmt((float)$viewed['service_charge']) ?></span></div>
        <div class="total-row grand"><span>Total</span><span><?= fmt((float)$viewed['total']) ?></span></div>
      </div>

      <div style="margin-top:14px;">
        <a href="/views/pages/billing.php?order=<?= $viewed['id'] ?>" class="btn btn-success btn-sm">💰 Process Payment</a>
      </div>

    <?php else: ?>
      <div class="empty-state"><span class="empty-icon">📋</span><p>Select an order to view details</p></div>
    <?php endif; ?>
  </div>
</div>

<script>
let cart = {};
function addToCart(el) {
  const id    = el.dataset.id;
  const name  = el.dataset.name;
  const price = parseFloat(el.dataset.price);
  cart[id] = cart[id] || {id,name,price,qty:0};
  cart[id].qty++;
  document.getElementById('qty-'+id).textContent = '×'+cart[id].qty;
  el.classList.add('in-cart');
  updateCartSummary();
}
function updateCartSummary() {
  const items = Object.values(cart).filter(i=>i.qty>0);
  const el    = document.getElementById('cart-summary');
  if (items.length===0) { el.textContent='No items added yet'; document.getElementById('cart-json').value='[]'; return; }
  let total=0, html='';
  items.forEach(i=>{ total+=i.price*i.qty; html+=`<div style="display:flex;justify-content:space-between;"><span>${i.qty}× ${i.name}</span><span>£${(i.price*i.qty).toFixed(2)}</span></div>`; });
  el.innerHTML=html+`<div style="font-weight:700;border-top:1px solid var(--col-border);margin-top:8px;padding-top:8px;display:flex;justify-content:space-between;"><span>Subtotal</span><span>£${total.toFixed(2)}</span></div>`;
  document.getElementById('cart-json').value=JSON.stringify(items.map(i=>({id:i.id,qty:i.qty})));
}
function toggleNewForm() {
  const f=document.getElementById('new-order-form');
  f.style.display=f.style.display==='none'?'block':'none';
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
