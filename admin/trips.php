<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_admin();
require_once __DIR__ . '/../includes/supabase.php';

$trips = sb_select('shuttleTrips', 'select=*');

$pageTitle = 'Trips — Admin';
$activeTab = 'trips';
require __DIR__ . '/../includes/admin_nav.php';
?>

<h2 style="margin-top:0">Trips <span class="muted" style="font-weight:400;font-size:13px">(auto-refreshes every 4s)</span></h2>
<div id="tripsList"></div>

<script>
const tripsList = document.getElementById('tripsList');

function esc(v) {
  return String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function badgeClass(status) {
  if (status === 'enroute') return 'blue';
  if (status === 'completed') return 'green';
  return 'orange';
}

function renderTrips(trips) {
  if (!trips.length) { tripsList.innerHTML = '<p class="muted">No trips yet today.</p>'; return; }
  tripsList.innerHTML = trips.map(t => {
    const seats = (t.seatLayout || []).reduce((a, b) => a + b, 0);
    return `<div class="list-item">
      <div class="grow">
        <b>${esc(t.driverName || '(unassigned)')}</b>
        <div class="muted">${esc(t.vehicleDetails || '—')} · Slot ${esc(t.departureSlot || '—')} · ${seats || '—'} seats</div>
      </div>
      <span class="badge ${badgeClass(t.status)}">${esc(t.status || 'scheduled')}</span>
    </div>`;
  }).join('');
}

renderTrips(<?php echo json_encode($trips); ?>);

setInterval(() => {
  fetch('../api/admin-trips.php')
    .then(r => r.json())
    .then(trips => { if (Array.isArray(trips)) renderTrips(trips); })
    .catch(() => {});
}, 4000);
</script>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
