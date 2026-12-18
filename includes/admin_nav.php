<?php
// Included by every admin/*.php page after require_admin().
// Expects $activeTab to be set (e.g. 'routes') before including this file.
$adminTabs = [
    'routes'     => ['label' => 'Routes',     'href' => 'routes.php'],
    'trips'      => ['label' => 'Trips',      'href' => 'trips.php'],
    'passengers' => ['label' => 'Passengers', 'href' => 'passengers.php'],
    'users'      => ['label' => 'Users',      'href' => 'users.php'],
    'drivers'    => ['label' => 'Drivers',    'href' => 'drivers.php'],
    'requests'   => ['label' => 'Requests',   'href' => 'requests.php'],
    'articles'   => ['label' => 'Articles',   'href' => 'articles.php'],
    'surveys'    => ['label' => 'Surveys',    'href' => 'surveys.php'],
];
$activeTab = $activeTab ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($pageTitle ?? 'Admin — Urban Karwaa'); ?></title>
<link rel="apple-touch-icon" sizes="180x180" href="../assets/images/urban-karwaa/logo.png" />
<link rel="icon" type="image/png" sizes="32x32" href="../assets/images/urban-karwaa/logo.png" />
<link rel="preconnect" href="https://fonts.googleapis.com/">
<link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Manrope:wght@200..800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../admin-style.css">
</head>
<body class="console">
  <div class="console-topbar">
    <div class="console-topbar__brand">
      <img src="../assets/images/urban-karwaa/logo-icon.png" alt="Urban Karwaa">
      <h1>Urban Karwaa — Admin</h1>
    </div>
    <div style="display:flex;align-items:center;gap:14px">
      <span class="muted"><?php echo htmlspecialchars(ADMIN_EMAIL); ?></span>
      <a href="../admin-logout.php" class="btn ghost sm" style="color:#fff;border-color:rgba(255,255,255,.3)">Logout</a>
    </div>
  </div>
  <div class="console-wrap">
    <div class="tabs">
      <?php foreach ($adminTabs as $key => $tab): ?>
        <a class="tab<?php echo $key === $activeTab ? ' active' : ''; ?>" href="<?php echo $tab['href']; ?>"><?php echo $tab['label']; ?></a>
      <?php endforeach; ?>
    </div>
