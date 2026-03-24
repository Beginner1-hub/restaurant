<?php
require_once __DIR__ . '/../../app/bootstrap.php';
AuthMiddleware::require('menu');
$pageTitle = 'Menu';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    CsrfMiddleware::validate();
    if (isset($_POST['add_item'])) {
        MenuModel::create(trim($_POST['name']),trim($_POST['desc']??''),(float)$_POST['price'],(int)$_POST['category_id'],(int)($_POST['prep']??15));
        $_SESSION['toast']=['msg'=>'Menu item added','type'=>'success'];
    } elseif (isset($_POST['update_item'])) {
        MenuModel::update((int)$_POST['item_id'],trim($_POST['name']),trim($_POST['desc']??''),(float)$_POST['price'],(int)$_POST['category_id']);
        $_SESSION['toast']=['msg'=>'Item updated','type'=>'success'];
    } elseif (isset($_POST['toggle_item'])) {
        MenuModel::toggleAvailable((int)$_POST['item_id']);
        $_SESSION['toast']=['msg'=>'Item availability toggled','type'=>'success'];
    } elseif (isset($_POST['delete_item'])) {
        MenuModel::delete((int)$_POST['item_id']);
        $_SESSION['toast']=['msg'=>'Item deleted','type'=>'success'];
    }
    header('Location: /views/pages/menu.php'); exit;
}

$allItems   = MenuModel::all();
$categories = MenuModel::categories();
$grouped    = [];
foreach ($allItems as $item) { $grouped[$item['category']][] = $item; }

include __DIR__ . '/../layouts/header.php';
?>

<div class="section-header">
  <div class="section-title">Menu Management</div>
  <button class="btn btn-primary btn-sm" onclick="toggleAddForm()">＋ Add Item</button>
</div>

<!-- Add form -->
<div id="add-form" style="display:none;margin-bottom:24px;">
  <div class="panel">
    <div style="font-weight:700;font-size:16px;margin-bottom:14px;">New Menu Item</div>
    <form method="POST">
      <?= CsrfMiddleware::field() ?>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Name *</label>
          <input class="form-input" name="name" required placeholder="Dish name">
        </div>
        <div class="form-group">
          <label class="form-label">Category *</label>
          <select class="form-input" name="category_id" required>
            <?php foreach ($categories as $c): ?>
            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Price (£) *</label>
          <input class="form-input" type="number" name="price" step="0.01" min="0" required placeholder="0.00">
        </div>
        <div class="form-group">
          <label class="form-label">Prep Time (mins)</label>
          <input class="form-input" type="number" name="prep" value="15" min="0" max="120">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <input class="form-input" name="desc" placeholder="Short description…">
      </div>
      <div style="display:flex;gap:10px;">
        <button type="submit" name="add_item" value="1" class="btn btn-primary">Add to Menu</button>
        <button type="button" class="btn btn-outline" onclick="toggleAddForm()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Menu items by category -->
<?php foreach ($grouped as $cat => $items): ?>
<div style="margin-bottom:24px;">
  <div style="font-size:12px;font-weight:700;color:var(--col-muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:10px;"><?= htmlspecialchars($cat) ?></div>
  <div class="panel" style="padding:0;overflow:hidden;">
    <table style="width:100%;border-collapse:collapse;font-size:13px;">
      <thead>
        <tr style="background:var(--col-surface2);">
          <th class="th">Name</th><th class="th">Description</th><th class="th">Price</th><th class="th">Prep</th><th class="th">Status</th><th class="th">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item): ?>
        <tr style="border-bottom:1px solid var(--col-border);<?= !$item['available']?'opacity:.55;':'' ?>">
          <td class="td" style="font-weight:600;"><?= htmlspecialchars($item['name']) ?></td>
          <td class="td" style="color:var(--col-muted);"><?= htmlspecialchars(substr($item['description']??'',0,60)) ?></td>
          <td class="td"><?= fmt((float)$item['price']) ?></td>
          <td class="td"><?= $item['prep_time_mins'] ?>m</td>
          <td class="td"><span class="badge <?= $item['available']?'badge-confirmed':'badge-cancelled' ?>"><?= $item['available']?'Active':'Inactive' ?></span></td>
          <td class="td">
            <form method="POST" style="display:inline-flex;gap:6px;">
              <?= CsrfMiddleware::field() ?>
              <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
              <button type="submit" name="toggle_item" value="1" class="btn btn-outline btn-sm"><?= $item['available']?'Disable':'Enable' ?></button>
              <button type="button" class="btn btn-outline btn-sm" onclick="editItem(<?= htmlspecialchars(json_encode($item),ENT_QUOTES) ?>)">Edit</button>
              <button type="submit" name="delete_item" value="1" class="btn btn-danger btn-sm" onclick="return confirm('Delete this item?')">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endforeach; ?>

<!-- Edit modal -->
<div id="edit-modal" class="modal-overlay" style="display:none;">
  <div class="modal">
    <div class="modal-title">Edit Menu Item</div>
    <form method="POST">
      <?= CsrfMiddleware::field() ?>
      <input type="hidden" name="item_id" id="edit-id">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Name</label>
          <input class="form-input" name="name" id="edit-name" required>
        </div>
        <div class="form-group">
          <label class="form-label">Category</label>
          <select class="form-input" name="category_id" id="edit-cat">
            <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Price (£)</label>
        <input class="form-input" type="number" step="0.01" name="price" id="edit-price" required>
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <input class="form-input" name="desc" id="edit-desc">
      </div>
      <div style="display:flex;gap:10px;margin-top:16px;">
        <button type="submit" name="update_item" value="1" class="btn btn-primary">Save Changes</button>
        <button type="button" class="btn btn-outline" onclick="closeEdit()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
function toggleAddForm(){const f=document.getElementById('add-form');f.style.display=f.style.display==='none'?'block':'none';}
function editItem(item){
  document.getElementById('edit-id').value   = item.id;
  document.getElementById('edit-name').value = item.name;
  document.getElementById('edit-price').value= item.price;
  document.getElementById('edit-desc').value = item.description||'';
  document.getElementById('edit-cat').value  = item.category_id;
  document.getElementById('edit-modal').style.display='flex';
}
function closeEdit(){document.getElementById('edit-modal').style.display='none';}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
