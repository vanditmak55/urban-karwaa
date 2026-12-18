<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_admin();
require_once __DIR__ . '/../includes/supabase.php';

const VEHICLE_TYPES = ['Sedan', 'SUV', 'Van', 'Tempo Traveller', 'Minibus', 'Bus'];

function compose_vehicle($type, $brand, $seats, $plate) {
    $parts = [];
    if ($type) $parts[] = $type;
    if ($brand) $parts[] = $brand;
    if ($seats > 0) $parts[] = "$seats-seater";
    if ($plate) $parts[] = strtoupper($plate);
    return implode(' · ', $parts);
}

$error = '';
$action = $_GET['action'] ?? 'list';
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_block'])) {
    $id = $_POST['id'];
    $newStatus = $_POST['blocked'] === '1' ? 'yes' : 'no';
    sb_update('drivers', 'id=eq.' . urlencode($id), ['blockStatus' => $newStatus]);
    header('Location: drivers.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_driver'])) {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $vehicleType = $_POST['vehicleType'] ?? '';
    $vehicleBrand = trim($_POST['vehicleBrand'] ?? '');
    $plateNumber = trim($_POST['plateNumber'] ?? '');
    $seatLayoutRaw = trim($_POST['seatLayout'] ?? '');
    $id = trim($_POST['id'] ?? '');

    $seatLayout = array_values(array_filter(array_map(function ($n) {
        return (int) trim($n);
    }, explode(',', $seatLayoutRaw)), function ($n) { return $n > 0; }));

    if (!preg_match('/^[^@\s]+@[^@\s]+\.[^@\s]+$/', $email)) $error = 'Enter a valid email.';
    elseif (strlen($name) < 2) $error = 'Enter the driver\'s name.';
    elseif (!preg_match('/^\d{10}$/', $phone)) $error = 'Phone must be exactly 10 digits.';
    elseif (!$plateNumber) $error = 'Plate number is required.';
    elseif (!$seatLayout) $error = 'Enter seats per row, e.g. 2,2,2,3.';

    if (!$error) {
        $rowId = $id;
        if (!$rowId) {
            $existingByEmail = sb_select('drivers', 'select=id&email=eq.' . urlencode($email));
            $rowId = $existingByEmail ? $existingByEmail[0]['id'] : sb_uuid4();
        }
        $existing = sb_select('drivers', 'select=blockStatus&id=eq.' . urlencode($rowId));
        $seats = array_sum($seatLayout);
        $row = [
            'id' => $rowId,
            'email' => $email,
            'shuttleDriverName' => $name,
            'phoneNumber' => $phone,
            'vehicleType' => $vehicleType,
            'vehicleBrand' => $vehicleBrand,
            'vehicleSeats' => $seats,
            'plateNumber' => strtoupper($plateNumber),
            'seatLayout' => $seatLayout,
            'vehicleDetails' => compose_vehicle($vehicleType, $vehicleBrand, $seats, $plateNumber),
            'blockStatus' => $existing ? ($existing[0]['blockStatus'] ?? 'no') : 'no',
        ];
        sb_upsert('drivers', $row);
        header('Location: drivers.php');
        exit;
    }
}

if ($action === 'new') {
    $editing = ['id' => '', 'email' => '', 'shuttleDriverName' => '', 'phoneNumber' => '', 'vehicleType' => '', 'vehicleBrand' => '', 'plateNumber' => '', 'seatLayout' => []];
} elseif ($action === 'edit' && !empty($_GET['id'])) {
    $rows = sb_select('drivers', 'select=*&id=eq.' . urlencode($_GET['id']));
    $editing = $rows[0] ?? null;
}

$drivers = sb_select('drivers', 'select=*&order=shuttleDriverName.asc');

$pageTitle = 'Drivers — Admin';
$activeTab = 'drivers';
require __DIR__ . '/../includes/admin_nav.php';
?>

<?php if ($editing): ?>
  <h2 style="margin-top:0"><?php echo $editing['id'] ? 'Edit driver' : 'Add driver'; ?></h2>
  <div class="form-card">
    <?php if ($error): ?><p class="error-text"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
    <form method="post">
      <input type="hidden" name="save_driver" value="1">
      <input type="hidden" name="id" value="<?php echo htmlspecialchars($editing['id']); ?>">
      <label class="field"><span>Email</span>
        <input type="email" name="email" value="<?php echo htmlspecialchars($editing['email'] ?? ''); ?>" <?php echo $editing['id'] ? 'readonly' : ''; ?> required>
      </label>
      <label class="field"><span>Driver name</span><input type="text" name="name" value="<?php echo htmlspecialchars($editing['shuttleDriverName'] ?? ''); ?>" required></label>
      <label class="field"><span>Phone (10 digits)</span><input type="text" name="phone" value="<?php echo htmlspecialchars($editing['phoneNumber'] ?? ''); ?>" required></label>
      <label class="field"><span>Vehicle type</span>
        <select name="vehicleType" required>
          <option value="">Select…</option>
          <?php foreach (VEHICLE_TYPES as $vt): ?>
            <option value="<?php echo $vt; ?>" <?php echo ($editing['vehicleType'] ?? '') === $vt ? 'selected' : ''; ?>><?php echo $vt; ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field"><span>Vehicle brand (optional)</span><input type="text" name="vehicleBrand" value="<?php echo htmlspecialchars($editing['vehicleBrand'] ?? ''); ?>"></label>
      <label class="field"><span>Plate number</span><input type="text" name="plateNumber" value="<?php echo htmlspecialchars($editing['plateNumber'] ?? ''); ?>" required></label>
      <label class="field"><span>Seats per row (comma-separated, e.g. 2,2,2,3)</span>
        <input type="text" name="seatLayout" value="<?php echo htmlspecialchars(implode(',', $editing['seatLayout'] ?? [])); ?>" required>
      </label>
      <button type="submit" class="btn">Save driver</button>
      <a href="drivers.php" class="btn ghost">Cancel</a>
    </form>
  </div>
<?php else: ?>
  <h2 style="margin-top:0">Drivers (<?php echo count($drivers); ?>)</h2>
  <a href="?action=new" class="btn" style="margin-bottom:14px;display:inline-block">+ Add driver</a>

  <?php if (!$drivers): ?>
    <p class="muted">No drivers yet.</p>
  <?php endif; ?>

  <?php foreach ($drivers as $d):
    $blocked = ($d['blockStatus'] ?? 'no') === 'yes';
  ?>
    <div class="list-item">
      <div class="grow">
        <b><?php echo htmlspecialchars($d['shuttleDriverName'] ?: '(unregistered)'); ?></b>
        <div class="muted"><?php echo htmlspecialchars($d['email'] ?: ''); ?> · <?php echo htmlspecialchars($d['phoneNumber'] ?: ''); ?> · <?php echo htmlspecialchars($d['vehicleDetails'] ?: ''); ?></div>
      </div>
      <span class="badge <?php echo $blocked ? 'red' : 'green'; ?>"><?php echo $blocked ? 'Blocked' : 'Active'; ?></span>
      <a href="?action=edit&id=<?php echo urlencode($d['id']); ?>" class="btn sm ghost">Edit</a>
      <form method="post" style="margin:0">
        <input type="hidden" name="toggle_block" value="1">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($d['id']); ?>">
        <input type="hidden" name="blocked" value="<?php echo $blocked ? '0' : '1'; ?>">
        <button type="submit" class="btn sm <?php echo $blocked ? '' : 'danger'; ?>"><?php echo $blocked ? 'Unblock' : 'Block'; ?></button>
      </form>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
