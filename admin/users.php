<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_admin();
require_once __DIR__ . '/../includes/supabase.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_block'])) {
    $id = $_POST['id'];
    $newStatus = $_POST['blocked'] === '1' ? 'yes' : 'no';
    sb_update('users', 'id=eq.' . urlencode($id), ['blockStatus' => $newStatus]);
    header('Location: users.php');
    exit;
}

$users = sb_select('users', 'select=*&order=name.asc');

$pageTitle = 'Users — Admin';
$activeTab = 'users';
require __DIR__ . '/../includes/admin_nav.php';
?>

<h2 style="margin-top:0">Users (<?php echo count($users); ?>)</h2>

<?php if (!$users): ?>
  <p class="muted">No users yet.</p>
<?php endif; ?>

<?php foreach ($users as $u):
  $blocked = ($u['blockStatus'] ?? 'no') === 'yes';
?>
  <div class="list-item">
    <div class="grow">
      <b><?php echo htmlspecialchars($u['name'] ?: '(no name)'); ?></b>
      <div class="muted"><?php echo htmlspecialchars($u['email'] ?: $u['phone'] ?: ''); ?></div>
    </div>
    <span class="badge <?php echo $blocked ? 'red' : 'green'; ?>"><?php echo $blocked ? 'Blocked' : 'Active'; ?></span>
    <form method="post" style="margin:0">
      <input type="hidden" name="toggle_block" value="1">
      <input type="hidden" name="id" value="<?php echo htmlspecialchars($u['id']); ?>">
      <input type="hidden" name="blocked" value="<?php echo $blocked ? '0' : '1'; ?>">
      <button type="submit" class="btn sm <?php echo $blocked ? '' : 'danger'; ?>"><?php echo $blocked ? 'Unblock' : 'Block'; ?></button>
    </form>
  </div>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
