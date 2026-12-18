<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_admin();
require_once __DIR__ . '/../includes/supabase.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    sb_delete('surveys', 'id=eq.' . urlencode($_POST['delete_id']));
    header('Location: surveys.php');
    exit;
}

$surveys = sb_select('surveys', 'select=*&order=createdAt.desc');

$pageTitle = 'Surveys — Admin';
$activeTab = 'surveys';
require __DIR__ . '/../includes/admin_nav.php';
?>

<h2 style="margin-top:0">Survey responses (<?php echo count($surveys); ?>)</h2>

<?php if (!$surveys): ?>
  <p class="muted">No survey responses yet.</p>
<?php endif; ?>

<?php foreach ($surveys as $s):
  $when = !empty($s['createdAt']) ? date('d M Y, H:i', intval($s['createdAt']) / 1000) : '';
?>
  <div class="list-item">
    <div class="grow">
      <b><?php echo htmlspecialchars($s['name'] ?: '(no name)'); ?></b>
      <div class="muted">
        <?php echo htmlspecialchars($s['email'] ?: ''); ?> · <?php echo htmlspecialchars($s['phone'] ?: ''); ?><br>
        <?php echo htmlspecialchars($s['pickupLocation'] ?: '—'); ?> → <?php echo htmlspecialchars($s['dropLocation'] ?: '—'); ?>
        <?php if (!empty($s['notes'])): ?><br><?php echo htmlspecialchars($s['notes']); ?><?php endif; ?>
        <br><?php echo htmlspecialchars($when); ?>
      </div>
    </div>
    <form method="post" onsubmit="return confirm('Delete this survey response?')" style="margin:0">
      <input type="hidden" name="delete_id" value="<?php echo htmlspecialchars($s['id']); ?>">
      <button type="submit" class="btn sm danger">Delete</button>
    </form>
  </div>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
