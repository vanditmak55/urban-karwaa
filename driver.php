<?php
require_once __DIR__ . '/includes/driver_auth.php';
csrf_check();
csrf_protect_forms();
require_driver();
require_once __DIR__ . '/includes/supabase.php';

const DRIVER_VEHICLE_TYPES = ['Sedan', 'SUV', 'Van', 'Tempo Traveller', 'Minibus', 'Bus'];

function driver_compose_vehicle($type, $brand, $seats, $plate) {
    $parts = [];
    if ($type) $parts[] = $type;
    if ($brand) $parts[] = $brand;
    if ($seats > 0) $parts[] = "$seats-seater";
    if ($plate) $parts[] = strtoupper($plate);
    return implode(' · ', $parts);
}

$userId = $_SESSION['driver']['id'];
$email = $_SESSION['driver']['email'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $vehicleType = $_POST['vehicleType'] ?? '';
    $vehicleBrand = trim($_POST['vehicleBrand'] ?? '');
    $plateNumber = trim($_POST['plateNumber'] ?? '');
    $seatLayoutRaw = trim($_POST['seatLayout'] ?? '');
    $seatLayout = array_values(array_filter(array_map(function ($n) { return (int) trim($n); }, explode(',', $seatLayoutRaw)), function ($n) { return $n > 0; }));

    if (strlen($name) < 2) $error = "Enter your name.";
    elseif (!preg_match('/^\d{10}$/', $phone)) $error = 'Phone must be exactly 10 digits.';
    elseif (!$vehicleType) $error = 'Select a vehicle type.';
    elseif (!$plateNumber) $error = 'Plate number is required.';
    elseif (!$seatLayout) $error = 'Enter seats per row, e.g. 2,2,2,3.';

    if (!$error) {
        $existing = sb_select('drivers', 'select=blockStatus&id=eq.' . urlencode($userId));
        $seats = array_sum($seatLayout);
        sb_upsert('drivers', [
            'id' => $userId,
            'email' => strtolower(trim($email)),
            'shuttleDriverName' => $name,
            'phoneNumber' => $phone,
            'vehicleType' => $vehicleType,
            'vehicleBrand' => $vehicleBrand,
            'vehicleSeats' => $seats,
            'plateNumber' => strtoupper($plateNumber),
            'seatLayout' => $seatLayout,
            'vehicleDetails' => driver_compose_vehicle($vehicleType, $vehicleBrand, $seats, $plateNumber),
            'blockStatus' => $existing ? ($existing[0]['blockStatus'] ?? 'no') : 'no',
        ]);
        header('Location: driver.php');
        exit;
    }
}

$driverRecord = driver_claim($userId, $email);
$isRegistered = !empty($driverRecord['shuttleDriverName']) && !empty($driverRecord['phoneNumber']);
$showForm = !$isRegistered || isset($_GET['edit']);

$myRoutes = [];
if ($isRegistered) {
    $allRoutes = sb_select('shuttleRoutes', 'select=*&order=name.asc');
    $myRoutes = array_values(array_filter($allRoutes, function ($r) use ($userId, $driverRecord) {
        return (!empty($r['driverId']) && $r['driverId'] === $userId)
            || (!empty($r['driverPhone']) && $driverRecord && $r['driverPhone'] === $driverRecord['phoneNumber']);
    }));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Driver Dashboard — Urban Karwaa</title>
<link rel="apple-touch-icon" sizes="180x180" href="assets/images/urban-karwaa/logo.png" />
<link rel="icon" type="image/png" sizes="32x32" href="assets/images/urban-karwaa/logo.png" />
<link rel="preconnect" href="https://fonts.googleapis.com/">
<link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Manrope:wght@200..800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin-style.css">
</head>
<body class="console">
  <div class="console-topbar">
    <div class="console-topbar__brand">
      <img src="assets/images/urban-karwaa/logo-icon.png" alt="Urban Karwaa">
      <div>
        <h1>Driver Dashboard</h1>
        <div class="muted">Welcome back, <?php echo htmlspecialchars($driverRecord['shuttleDriverName'] ?? $email); ?></div>
      </div>
    </div>
    <a href="driver-logout.php" class="btn ghost sm" style="color:#fff;border-color:rgba(255,255,255,.3)">Logout</a>
  </div>
  <div class="console-wrap">

<?php if ($showForm): ?>
  <div class="form-card" style="max-width:520px">
    <h3 style="margin-top:0"><?php echo $isRegistered ? 'Edit your details' : 'Complete your driver profile'; ?></h3>
    <?php if ($error): ?><p class="error-text"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
    <form method="post">
      <input type="hidden" name="save_profile" value="1">
      <label class="field"><span>Full name</span><input type="text" name="name" value="<?php echo htmlspecialchars($driverRecord['shuttleDriverName'] ?? ''); ?>" required></label>
      <label class="field"><span>Phone (10 digits)</span><input type="text" name="phone" value="<?php echo htmlspecialchars($driverRecord['phoneNumber'] ?? ''); ?>" required></label>
      <label class="field"><span>Vehicle type</span>
        <select name="vehicleType" required>
          <option value="">Select…</option>
          <?php foreach (DRIVER_VEHICLE_TYPES as $vt): ?>
            <option value="<?php echo $vt; ?>" <?php echo ($driverRecord['vehicleType'] ?? '') === $vt ? 'selected' : ''; ?>><?php echo $vt; ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field"><span>Vehicle brand (optional)</span><input type="text" name="vehicleBrand" value="<?php echo htmlspecialchars($driverRecord['vehicleBrand'] ?? ''); ?>"></label>
      <label class="field"><span>Plate number</span><input type="text" name="plateNumber" value="<?php echo htmlspecialchars($driverRecord['plateNumber'] ?? ''); ?>" required></label>
      <label class="field"><span>Seats per row (comma-separated, e.g. 2,2,2,3)</span>
        <input type="text" name="seatLayout" value="<?php echo htmlspecialchars(implode(',', $driverRecord['seatLayout'] ?? [])); ?>" required>
      </label>
      <button type="submit" class="btn">Save details</button>
      <?php if ($isRegistered): ?><a href="driver.php" class="btn ghost">Cancel</a><?php endif; ?>
    </form>
  </div>

<?php else: ?>
  <div class="form-card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
      <b><?php echo htmlspecialchars($driverRecord['shuttleDriverName']); ?></b>
      <div class="muted">
        <?php echo htmlspecialchars($driverRecord['phoneNumber']); ?> ·
        <?php echo htmlspecialchars($email); ?> ·
        <?php echo htmlspecialchars($driverRecord['vehicleDetails'] ?: '—'); ?> ·
        <?php echo (int) array_sum($driverRecord['seatLayout'] ?? []); ?> seats ·
        Plate <?php echo htmlspecialchars($driverRecord['plateNumber'] ?: '—'); ?>
      </div>
    </div>
    <a href="?edit=1" class="btn sm ghost">Edit</a>
  </div>

  <?php if (!$myRoutes): ?>
    <div class="form-card" style="text-align:center;padding:32px">
      <div style="font-size:40px;margin-bottom:12px">🚌</div>
      <h3 style="margin:0 0 8px">No routes assigned</h3>
      <p class="muted">Admin can assign you to a route from the Routes tab.</p>
    </div>
  <?php else: ?>
    <?php foreach ($myRoutes as $route):
      $stops = $route['stops'] ?? [];
      $slots = $route['departureSlots'] ?? [];
      $seats = array_sum($route['seatLayout'] ?? []);
    ?>
      <div class="form-card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:12px">
          <div>
            <div style="font-size:17px;font-weight:800"><?php echo htmlspecialchars($route['name']); ?></div>
            <div class="muted"><?php echo htmlspecialchars($route['vehicleDetails'] ?: 'Vehicle TBD'); ?> · <?php echo $seats ?: '—'; ?> seats</div>
          </div>
          <div style="text-align:right">
            <div class="muted" style="font-size:12px">Stops</div>
            <div style="font-weight:700"><?php echo count($stops); ?></div>
          </div>
        </div>

        <div style="margin-bottom:14px">
          <div class="muted" style="font-size:11px;font-weight:800;letter-spacing:1px;text-transform:uppercase;margin-bottom:8px">Route stops</div>
          <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center">
            <?php foreach ($stops as $i => $s): ?>
              <span class="badge blue"><?php echo htmlspecialchars($s['name']); ?></span>
              <?php if ($i < count($stops) - 1): ?><span style="color:var(--accent);font-weight:700">→</span><?php endif; ?>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="muted" style="font-size:11px;font-weight:800;letter-spacing:1px;text-transform:uppercase;margin-bottom:8px">Today's trips</div>
        <?php foreach ($slots as $slot): ?>
          <a class="list-item" style="text-decoration:none;color:inherit" href="driver/trip.php?routeId=<?php echo urlencode($route['id']); ?>&slot=<?php echo urlencode($slot); ?>">
            <div class="grow"><b>Departure <?php echo htmlspecialchars($slot); ?></b></div>
            <span class="badge orange">Open trip →</span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
<?php endif; ?>

  </div>
</body>
</html>
