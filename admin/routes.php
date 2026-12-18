<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_admin();
require_once __DIR__ . '/../includes/supabase.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    sb_delete('shuttleRoutes', 'id=eq.' . urlencode($_POST['delete_id']));
    header('Location: routes.php');
    exit;
}

$routes = sb_select('shuttleRoutes', 'select=*&order=name.asc');

$pageTitle = 'Routes — Admin';
$activeTab = 'routes';
require __DIR__ . '/../includes/admin_nav.php';
?>

<h2 style="margin-top:0">Routes (<?php echo count($routes); ?>)</h2>
<a href="route-form.php" class="btn" style="margin-bottom:14px;display:inline-block">+ Add route</a>

<?php if (!$routes): ?>
  <p class="muted">No routes yet.</p>
<?php endif; ?>

<?php foreach ($routes as $r):
  $stops = $r['stops'] ?? [];
  $slots = $r['departureSlots'] ?? [];
?>
  <div class="list-item">
    <div class="grow">
      <b><?php echo htmlspecialchars($r['name'] ?: '(unnamed)'); ?></b>
      <div class="muted">
        <?php echo count($stops); ?> stops · ₹<?php echo htmlspecialchars($r['fareInr'] ?? 0); ?> base fare ·
        <?php echo htmlspecialchars(implode(', ', $slots) ?: 'no departure times'); ?>
        <?php if (!empty($r['driverName'])): ?> · Driver: <?php echo htmlspecialchars($r['driverName']); ?><?php endif; ?>
      </div>
    </div>
    <a href="route-form.php?id=<?php echo urlencode($r['id']); ?>" class="btn sm ghost">Edit</a>
    <form method="post" onsubmit="return confirm('Delete this route?')" style="margin:0">
      <input type="hidden" name="delete_id" value="<?php echo htmlspecialchars($r['id']); ?>">
      <button type="submit" class="btn sm danger">Delete</button>
    </form>
  </div>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
