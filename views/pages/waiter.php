<?php
require_once __DIR__ . '/../../app/bootstrap.php';
AuthMiddleware::require('waiter');
$pageTitle = 'Waiter Station';

// Place order
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['place_order'])) {
    CsrfMiddleware::validate();
    $cart  = json_decode($_POST['cart_json']??'[]', true);
    $items = [];
    foreach ((array)$cart as $e) {
        $mid=(int)($e['id']??0); $qty=(int)($e['qty']??0);
        if ($mid>0&&$qty>0) $items[]=['menu_id'=>$mid,'qty'=>$qty,'special'=>''];
    }
    $result = OrderController::create((int)$_POST['table_id'], AuthMiddleware::userId(), $items, substr(trim($_POST['notes']??''),0,500));
    $_SESSION['toast'] = $result['success']
        ? ['msg'=>"Order #{$result['order_id']} sent to kitchen! 🍳",'type'=>'success']
        : ['msg'=>$result['error'],'type'=>'error'];
    header('Location: /views/pages/waiter.php'); exit;
}

// Mark served
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['mark_served'])) {
    CsrfMiddleware::validate();
    $r = OrderController::updateStatus((int)$_POST['order_id'], 'served');
    $_SESSION['toast'] = $r['success']
        ? ['msg'=>"Order #{$_POST['order_id']} marked as served",'type'=>'success']
        : ['msg'=>$r['error'],'type'=>'error'];
    header('Location: /views/pages/waiter.php'); exit;
}

$menuByCat    = MenuModel::groupedByCategory();
$allTables    = TableModel::all();
$myOrders     = OrderModel::byWaiter(AuthMiddleware::userId());
$readyOrders  = array_filter($myOrders, fn($o)=>$o['status']==='ready');
foreach ($myOrders as &$o) { $o['items'] = OrderModel::items($o['id']); } unset($o);
$availTables  = array_filter($allTables, fn($t)=>$t['status']==='available');

include __DIR__ . '/../layouts/header.php';
?>

<!-- Ready alert banner -->
<?php if (!empty($readyOrders)): ?>
<div class="ready-banner">
  <span style="font-size:24px;">🔔</span>
  <div>
    <div style="font-weight:700;"><?= count($readyOrders) ?> order<?= count($readyOrders)>1?'s':'' ?> ready to serve!</div>
    <div style="font-size:12px;opacity:.85;"><?= implode(', ',array_map(fn($o)=>($o['table_label']??'T'.$o['table_id']).' (#'.$o['id'].')',$readyOrders)) ?></div>
  </div>
</div>
<?php endif; ?>

<!-- Stats row -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px;">
  <div class="stat-card" style="--accent:#2563EB"><div class="stat-label">My Active Orders</div><div class="stat-value"><?= count($myOrders) ?></div></div>
  <div class="stat-card" style="--accent:#16A34A"><div class="stat-label">Ready to Serve</div><div class="stat-value"><?= count($readyOrders) ?></div></div>
  <div class="stat-card" style="--accent:#D97706"><div class="stat-label">Available Tables</div><div class="stat-value"><?= count($availTables) ?></div></div>
</div>

<div class="two-col" style="grid-template-columns:1fr 360px;">
  <!-- Left: New order form -->
  <div>
    <div class="panel" style="margin-bottom:20px;">
      <div style="font-size:17px;font-weight:700;margin-bottom:16px;">New Order</div>
      <form method="POST" id="waiter-form">
        <?= CsrfMiddleware::field() ?>
        <input type="hidden" name="cart_json" id="cart-json" value="[]">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Table *</label>
            <select class="form-input" name="table_id" required>
              <option value="">— select table —</option>
              <?php foreach ($availTables as $t): ?>
              <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['label']??'T'.$t['id']) ?> (<?= $t['seats'] ?> seats)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Notes / Allergies</label>
            <input class="form-input" name="notes" placeholder="e.g. No nuts, vegan…">
          </div>
        </div>

        <!-- Category tabs -->
        <div id="cat-tabs" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;">
          <?php $first=true; foreach (array_keys($menuByCat) as $cat): ?>
          <button type="button" class="btn btn-sm <?= $first?'btn-primary':'btn-outline' ?>" onclick="showCat('<?= htmlspecialchars($cat) ?>',this)"><?= htmlspecialchars($cat) ?></button>
          <?php $first=false; endforeach; ?>
        </div>

        <!-- Menu items per category -->
        <?php $first=true; foreach ($menuByCat as $cat => $items): ?>
        <div class="cat-panel" id="cat-<?= htmlspecialchars($cat) ?>" style="<?= $first?'':'display:none;' ?>">
          <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:8px;max-height:320px;overflow-y:auto;">
            <?php foreach ($items as $m): ?>
            <div class="menu-pick-card" data-id="<?= $m['id'] ?>" data-name="<?= htmlspecialchars($m['name'],ENT_QUOTES) ?>" data-price="<?= $m['price'] ?>" onclick="addItem(this)">
              <div class="mpcard-name"><?= htmlspecialchars($m['name']) ?></div>
              <div class="mpcard-meta"><?= fmt((float)$m['price']) ?></div>
              <div class="mpcard-qty" id="wqty-<?= $m['id'] ?>">×0</div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php $first=false; endforeach; ?>

        <!-- Cart -->
        <div id="cart-box" style="background:var(--col-surface2);border-radius:8px;padding:12px;margin:14px 0;font-size:13px;min-height:48px;">
          <span style="color:var(--col-muted);">Cart is empty</span>
        </div>

        <div style="display:flex;gap:10px;">
          <button type="submit" name="place_order" value="1" class="btn btn-primary">Send to Kitchen 🍳</button>
          <button type="button" class="btn btn-outline" onclick="clearCart()">Clear</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Right: My orders -->
  <div>
    <div style="font-weight:700;font-size:15px;margin-bottom:12px;">My Active Orders</div>
    <?php if (empty($myOrders)): ?>
      <div class="empty-state"><span class="empty-icon">🍽️</span><p>No active orders</p></div>
    <?php else: ?>
      <?php foreach ($myOrders as $o): ?>
      <div class="panel" style="margin-bottom:12px;padding:14px;">
        <div style="display:flex;justify-content:space-between;align-items:start;">
          <div>
            <div style="font-weight:700;">#<?= $o['id'] ?> &nbsp; <?= htmlspecialchars($o['table_label']??'T'.$o['table_id']) ?></div>
            <div style="font-size:12px;color:var(--col-muted);"><?= timeAgo($o['created_at']) ?> &nbsp;·&nbsp; <?= fmt((float)$o['total']) ?></div>
          </div>
          <span class="badge badge-<?= $o['status'] ?>"><?= $o['status'] ?></span>
        </div>
        <div style="margin:8px 0;font-size:13px;">
          <?php foreach ($o['items'] as $item): ?>
          <div><?= $item['qty'] ?>× <?= htmlspecialchars($item['name']) ?></div>
          <?php endforeach; ?>
        </div>
        <?php if ($o['status']==='ready'): ?>
        <form method="POST" style="margin-top:6px;">
          <?= CsrfMiddleware::field() ?>
          <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
          <button type="submit" name="mark_served" value="1" class="btn btn-success btn-sm" style="width:100%;">✓ Mark as Served</button>
        </form>
        <?php endif; ?>
        <?php if ($o['status']==='served'): ?>
        <a href="/views/pages/billing.php?order=<?= $o['id'] ?>" class="btn btn-outline btn-sm" style="display:block;text-align:center;margin-top:6px;">💰 Go to Billing</a>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<script>
let cart = {};

function showCat(cat, btn) {
  document.querySelectorAll('.cat-panel').forEach(el=>el.style.display='none');
  document.querySelectorAll('#cat-tabs .btn').forEach(b=>{b.className='btn btn-sm btn-outline';});
  document.getElementById('cat-'+cat).style.display='';
  btn.className='btn btn-sm btn-primary';
}

function addItem(el) {
  const id=el.dataset.id, name=el.dataset.name, price=parseFloat(el.dataset.price);
  cart[id]=cart[id]||{id,name,price,qty:0};
  cart[id].qty++;
  document.getElementById('wqty-'+id).textContent='×'+cart[id].qty;
  el.classList.add('in-cart');
  renderCart();
}

function clearCart() {
  Object.keys(cart).forEach(id=>{
    document.getElementById('wqty-'+id).textContent='×0';
    document.querySelectorAll(`[data-id="${id}"]`).forEach(el=>el.classList.remove('in-cart'));
  });
  cart={};
  renderCart();
}

function renderCart() {
  const items=Object.values(cart).filter(i=>i.qty>0);
  const box=document.getElementById('cart-box');
  if (!items.length) { box.innerHTML='<span style="color:var(--col-muted);">Cart is empty</span>'; document.getElementById('cart-json').value='[]'; return; }
  let total=0, html='';
  items.forEach(i=>{total+=i.price*i.qty; html+=`<div style="display:flex;justify-content:space-between;padding:2px 0;"><span>${i.qty}× ${i.name}</span><span>£${(i.price*i.qty).toFixed(2)}</span></div>`;});
  box.innerHTML=html+`<div style="font-weight:700;border-top:1px solid var(--col-border);margin-top:8px;padding-top:6px;display:flex;justify-content:space-between;"><span>Subtotal</span><span>£${total.toFixed(2)}</span></div>`;
  document.getElementById('cart-json').value=JSON.stringify(items.map(i=>({id:i.id,qty:i.qty})));
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
