<?php
require_once __DIR__ . '/../../app/bootstrap.php';
AuthMiddleware::require('admin');
$pageTitle = 'Admin';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    CsrfMiddleware::validate();
    if (isset($_POST['add_user'])) {
        $ok = UserModel::create(trim($_POST['name']),trim($_POST['role']),trim($_POST['username']),trim($_POST['password']),trim($_POST['email']??''));
        $_SESSION['toast']=$ok?['msg'=>'User created','type'=>'success']:['msg'=>'Username already exists','type'=>'error'];
    } elseif (isset($_POST['delete_user'])) {
        $ok = UserModel::delete((int)$_POST['user_id']);
        $_SESSION['toast']=$ok?['msg'=>'User deleted','type'=>'success']:['msg'=>'Cannot delete primary admin','type'=>'error'];
    } elseif (isset($_POST['change_password'])) {
        UserModel::updatePassword((int)$_POST['user_id'], $_POST['new_password']);
        $_SESSION['toast']=['msg'=>'Password updated','type'=>'success'];
    } elseif (isset($_POST['toggle_user'])) {
        $u = UserModel::find((int)$_POST['user_id']);
        if ($u) { UserModel::setActive((int)$_POST['user_id'], !$u['is_active']); $_SESSION['toast']=['msg'=>'User status toggled','type'=>'success']; }
    }
    header('Location: /views/pages/admin.php'); exit;
}

$users   = UserModel::all();
$auditLog = AuditLogger::recent(50);

include __DIR__ . '/../layouts/header.php';
?>

<div class="section-header">
  <div class="section-title">Admin Panel</div>
</div>

<!-- Add user -->
<div class="panel" style="margin-bottom:24px;">
  <div style="font-weight:700;font-size:16px;margin-bottom:14px;">Add New User</div>
  <form method="POST">
    <?= CsrfMiddleware::field() ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;">
      <div class="form-group"><label class="form-label">Full Name *</label><input class="form-input" name="name" required placeholder="Jane Smith"></div>
      <div class="form-group"><label class="form-label">Role *</label>
        <select class="form-input" name="role" required>
          <?php foreach (['Admin','Waiter','Kitchen','Cashier'] as $r): ?><option><?= $r ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Username *</label><input class="form-input" name="username" required placeholder="jsmith"></div>
      <div class="form-group"><label class="form-label">Password *</label><input class="form-input" type="password" name="password" required placeholder="min 8 chars"></div>
      <div class="form-group"><label class="form-label">Email</label><input class="form-input" type="email" name="email" placeholder="optional"></div>
    </div>
    <button type="submit" name="add_user" value="1" class="btn btn-primary" style="margin-top:8px;">Create User</button>
  </form>
</div>

<!-- Users table -->
<div class="panel" style="margin-bottom:24px;overflow-x:auto;">
  <div style="font-weight:700;font-size:16px;margin-bottom:14px;">Staff Accounts</div>
  <table style="width:100%;border-collapse:collapse;font-size:13px;">
    <thead><tr style="border-bottom:2px solid var(--col-border);">
      <th class="th">Name</th><th class="th">Username</th><th class="th">Role</th>
      <th class="th">Status</th><th class="th">Last Login</th><th class="th">Actions</th>
    </tr></thead>
    <tbody>
      <?php foreach ($users as $u): ?>
      <tr style="border-bottom:1px solid var(--col-border);">
        <td class="td" style="font-weight:600;"><?= htmlspecialchars($u['name']) ?></td>
        <td class="td" style="font-family:var(--font-mono);font-size:12px;"><?= htmlspecialchars($u['username']) ?></td>
        <td class="td"><span class="badge badge-<?= $u['role']==='Admin'?'preparing':($u['role']==='Kitchen'?'pending':($u['role']==='Cashier'?'confirmed':'served')) ?>"><?= $u['role'] ?></span></td>
        <td class="td"><span class="badge <?= $u['is_active']?'badge-confirmed':'badge-cancelled' ?>"><?= $u['is_active']?'Active':'Inactive' ?></span></td>
        <td class="td" style="font-size:12px;color:var(--col-muted);"><?= $u['last_login'] ? date('d/m/Y H:i',strtotime($u['last_login'])) : 'Never' ?></td>
        <td class="td">
          <form method="POST" style="display:inline-flex;gap:6px;flex-wrap:wrap;">
            <?= CsrfMiddleware::field() ?>
            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
            <button type="submit" name="toggle_user" value="1" class="btn btn-outline btn-sm"><?= $u['is_active']?'Disable':'Enable' ?></button>
            <?php if ($u['id'] !== 1): ?>
            <button type="submit" name="delete_user" value="1" class="btn btn-danger btn-sm" onclick="return confirm('Delete this user?')">Delete</button>
            <?php endif; ?>
            <button type="button" class="btn btn-outline btn-sm" onclick="showChangePwd(<?= $u['id'] ?>, '<?= htmlspecialchars($u['name'],ENT_QUOTES) ?>')">Password</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Audit log -->
<div class="panel" style="overflow-x:auto;">
  <div style="font-weight:700;font-size:16px;margin-bottom:14px;">Audit Log (last 50)</div>
  <table style="width:100%;border-collapse:collapse;font-size:12px;">
    <thead><tr style="border-bottom:2px solid var(--col-border);">
      <th class="th">Time</th><th class="th">User</th><th class="th">Action</th><th class="th">Entity</th><th class="th">IP</th>
    </tr></thead>
    <tbody>
      <?php foreach ($auditLog as $log): ?>
      <tr style="border-bottom:1px solid var(--col-border);">
        <td class="td" style="color:var(--col-muted);white-space:nowrap;"><?= date('d/m H:i',strtotime($log['created_at'])) ?></td>
        <td class="td"><?= htmlspecialchars($log['user_name']??'System') ?></td>
        <td class="td"><code style="background:var(--col-surface2);padding:2px 6px;border-radius:4px;font-size:11px;"><?= htmlspecialchars($log['action']) ?></code></td>
        <td class="td" style="color:var(--col-muted);"><?= htmlspecialchars($log['entity_type']??'') ?> <?= $log['entity_id']?'#'.$log['entity_id']:'' ?></td>
        <td class="td" style="color:var(--col-muted);font-family:var(--font-mono);"><?= htmlspecialchars($log['ip_address']??'') ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Change password modal -->
<div id="pwd-modal" class="modal-overlay" style="display:none;">
  <div class="modal">
    <div class="modal-title">Change Password</div>
    <p id="pwd-name" style="color:var(--col-muted);margin-bottom:16px;"></p>
    <form method="POST">
      <?= CsrfMiddleware::field() ?>
      <input type="hidden" name="user_id" id="pwd-uid">
      <div class="form-group">
        <label class="form-label">New Password</label>
        <input class="form-input" type="password" name="new_password" required minlength="8">
      </div>
      <div style="display:flex;gap:10px;margin-top:16px;">
        <button type="submit" name="change_password" value="1" class="btn btn-primary">Update Password</button>
        <button type="button" class="btn btn-outline" onclick="document.getElementById('pwd-modal').style.display='none'">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
function showChangePwd(id, name){
  document.getElementById('pwd-uid').value=id;
  document.getElementById('pwd-name').textContent='Changing password for: '+name;
  document.getElementById('pwd-modal').style.display='flex';
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
