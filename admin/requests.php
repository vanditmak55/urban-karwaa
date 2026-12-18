<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_admin();
require_once __DIR__ . '/../includes/supabase.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_status'])) {
    sb_update('routeRequests', 'id=eq.' . urlencode($_POST['id']), ['status' => $_POST['set_status']]);
    header('Location: requests.php');
    exit;
}

$requests = sb_select('routeRequests', 'select=*&order=createdAt.desc');

$pageTitle = 'Route Requests — Admin';
$activeTab = 'requests';
require __DIR__ . '/../includes/admin_nav.php';
?>

<h2 style="margin-top:0">Route requests (<?php echo count($requests); ?>)</h2>

<?php if (!$requests): ?>
  <p class="muted">No route requests yet.</p>
<?php endif; ?>

<?php foreach ($requests as $r):
  $status = $r['status'] ?? 'pending';
  $badgeClass = $status === 'approved' ? 'green' : ($status === 'rejected' ? 'red' : 'orange');
?>
  <div class="list-item">
    <div class="grow">
      <b><?php echo htmlspecialchars($r['routeName'] ?: '(unnamed route)'); ?></b>
      <div class="muted">
        <?php echo htmlspecialchars($r['fromStop'] ?: '—'); ?> → <?php echo htmlspecialchars($r['toStop'] ?: '—'); ?> ·
        Slot <?php echo htmlspecialchars($r['proposedSlot'] ?: '—'); ?> ·
        by <?php echo htmlspecialchars($r['driverName'] ?: '—'); ?>
        <?php if (!empty($r['note'])): ?><br><?php echo htmlspecialchars($r['note']); ?><?php endif; ?>
      </div>
    </div>
    <span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($status); ?></span>
    <?php if ($status === 'pending'): ?>
      <form method="post" style="margin:0">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($r['id']); ?>">
        <input type="hidden" name="set_status" value="approved">
        <button type="submit" class="btn sm">Approve</button>
      </form>
      <form method="post" style="margin:0">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($r['id']); ?>">
        <input type="hidden" name="set_status" value="rejected">
        <button type="submit" class="btn sm danger">Reject</button>
      </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
