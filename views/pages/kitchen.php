<?php
require_once __DIR__ . '/../../app/bootstrap.php';
AuthMiddleware::require('kitchen');
$pageTitle = 'Kitchen Queue';

// AJAX: poll board
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_GET['action']??'')==='poll') {
    header('Content-Type: application/json');
    $cols = [];
    foreach (['pending','preparing','ready'] as $s) {
        $orders = OrderModel::byStatus($s);
        foreach ($orders as &$o) {
            $o['items']    = OrderModel::items($o['id']);
            $o['age_mins'] = ageMin($o['created_at']);
        }
        $cols[$s] = $orders;
    }
    echo json_encode(['columns'=>$cols,'csrf'=>CsrfMiddleware::generate()]);
    exit;
}

// AJAX: update status
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_POST['action']??'')==='update') {
    header('Content-Type: application/json');
    CsrfMiddleware::validate();
    echo json_encode(OrderController::updateStatus((int)$_POST['order_id'], $_POST['status']??''));
    exit;
}

include __DIR__ . '/../layouts/header.php';
?>

<div class="section-header">
  <div class="section-title">Kitchen Queue</div>
  <div style="display:flex;align-items:center;gap:12px;">
    <span id="poll-pill" class="pill pill-green"><span class="live-dot"></span> Live</span>
    <span id="poll-cd" style="font-size:12px;color:var(--col-muted);">8s</span>
  </div>
</div>

<div class="kitchen-grid">
  <?php foreach (['pending'=>'⏳ Pending','preparing'=>'🔥 Preparing','ready'=>'✅ Ready'] as $col=>$label): ?>
  <div class="kitchen-col kitchen-col-<?= $col ?>">
    <div class="kitchen-col-header">
      <?= $label ?> <span class="count-badge" id="cnt-<?= $col ?>">0</span>
    </div>
    <div id="col-<?= $col ?>"><div class="ticket-empty">Loading…</div></div>
  </div>
  <?php endforeach; ?>
</div>

<script>
const colCfg = {
  pending:   {next:'preparing', btn:'Start Preparing', cls:'btn-warning'},
  preparing: {next:'ready',     btn:'Mark Ready',      cls:'btn-success'},
  ready:     {next:'served',    btn:'Mark Served',      cls:'btn-outline'},
};
let csrf = '', prevReady = 0, cd = 8, timer;

async function poll() {
  try {
    const r = await fetch('kitchen.php?action=poll',{headers:{'X-Requested-With':'XMLHttpRequest'}});
    const d = await r.json();
    csrf = d.csrf;
    ['pending','preparing','ready'].forEach(s => {
      const orders = d.columns[s]||[];
      document.getElementById('cnt-'+s).textContent = orders.length;
      document.getElementById('col-'+s).innerHTML = orders.length
        ? orders.map(o => ticket(o,s)).join('')
        : '<div class="ticket-empty">No orders</div>';
    });
    if ((d.columns.ready||[]).length > prevReady) beep();
    prevReady = (d.columns.ready||[]).length;
    document.getElementById('poll-pill').className='pill pill-green';
    document.getElementById('poll-pill').innerHTML='<span class="live-dot"></span> Live';
  } catch(e) {
    document.getElementById('poll-pill').className='pill pill-red';
    document.getElementById('poll-pill').innerHTML='⚠ Offline';
  }
}

function ticket(o, status) {
  const cfg = colCfg[status];
  const urgent = o.age_mins > 20;
  const items = (o.items||[]).map(i=>`<div class="ticket-item-row"><span class="t-qty">${i.qty}×</span>${esc(i.name)}${i.special_request?`<span class="t-special"> ⚑ ${esc(i.special_request)}</span>`:''}</div>`).join('');
  return `<div class="kitchen-ticket${urgent?' ticket-urgent':''}">
    <div class="ticket-hdr">
      <span class="t-id">#${o.id} · ${esc(o.table_label||'T'+o.table_id)}</span>
      <span class="${urgent?'badge-urgent':'t-age'}">${urgent?'⚠ ':''}${o.age_mins}m</span>
    </div>
    <div class="ticket-items">${items}</div>
    ${o.notes?`<div class="ticket-note">📝 ${esc(o.notes)}</div>`:''}
    <div class="t-waiter">Waiter: ${esc(o.waiter_name||'')}</div>
    <button class="btn ${cfg.cls} btn-sm" style="width:100%;margin-top:8px;"
      onclick="doUpdate(${o.id},'${cfg.next}',this)">${cfg.btn}</button>
  </div>`;
}

async function doUpdate(id, status, btn) {
  btn.disabled=true; btn.textContent='…';
  const fd=new FormData();
  fd.append('action','update'); fd.append('order_id',id);
  fd.append('status',status);  fd.append('_csrf_token',csrf);
  const r=await fetch('kitchen.php',{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest'},body:fd});
  const d=await r.json();
  if (d.success) poll(); else { showToast(d.error,'error'); btn.disabled=false; }
}

function beep(){try{const c=new AudioContext(),o=c.createOscillator();o.connect(c.destination);o.frequency.value=880;o.start();o.stop(c.currentTime+0.15);}catch(e){}}
function esc(s){const d=document.createElement('div');d.appendChild(document.createTextNode(s||''));return d.innerHTML;}

function startTimer(){
  clearInterval(timer); cd=8;
  timer=setInterval(()=>{cd--;document.getElementById('poll-cd').textContent=cd+'s';if(cd<=0){cd=8;poll();}},1000);
}
poll(); startTimer();
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
