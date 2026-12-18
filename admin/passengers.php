<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_admin();
require_once __DIR__ . '/../includes/supabase.php';

function seat_label_from_id($id) {
    if (!$id || !preg_match('/r(\d+)s(\d+)/', $id, $m)) return $id ?: '—';
    return ((int) $m[1] + 1) . chr(65 + (int) $m[2]);
}

$bookings = sb_select('shuttleBookings', 'select=*&order=createdAt.desc');

$pageTitle = 'Passengers — Admin';
$activeTab = 'passengers';
require __DIR__ . '/../includes/admin_nav.php';
?>

<h2 style="margin-top:0">Passengers / Bookings (<?php echo count($bookings); ?>)</h2>

<?php if (!$bookings): ?>
  <p class="muted">No bookings yet.</p>
<?php endif; ?>

<?php foreach ($bookings as $b):
  $cancelled = ($b['status'] ?? '') === 'cancelled';
  $when = !empty($b['createdAt']) ? date('d M Y, H:i', intval($b['createdAt']) / 1000) : '';
?>
  <div class="list-item">
    <div class="grow">
      <b><?php echo htmlspecialchars($b['userName'] ?: '(unknown)'); ?></b>
      <div class="muted">
        Seat <?php echo htmlspecialchars(seat_label_from_id($b['seatId'] ?? '')); ?> ·
        <?php echo htmlspecialchars($b['userPhone'] ?: ''); ?> ·
        Slot <?php echo htmlspecialchars($b['departureSlot'] ?: ''); ?> ·
        <?php echo htmlspecialchars($when); ?>
      </div>
    </div>
    <span class="badge <?php echo $cancelled ? 'red' : 'blue'; ?>"><?php echo htmlspecialchars($b['status'] ?: 'booked'); ?></span>
  </div>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
