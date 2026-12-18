<?php
require_once __DIR__ . '/includes/driver_auth.php';

if (!empty($_SESSION['driver']['id'])) {
    header('Location: driver.php');
    exit;
}

$error = $_GET['error'] ?? '';
$loginUrl = driver_google_login_url();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Driver Login — Urban Karwaa</title>
<link rel="apple-touch-icon" sizes="180x180" href="assets/images/urban-karwaa/logo.png" />
<link rel="icon" type="image/png" sizes="32x32" href="assets/images/urban-karwaa/logo.png" />
<link rel="preconnect" href="https://fonts.googleapis.com/">
<link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Manrope:wght@200..800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin-style.css">
</head>
<body class="console">
  <div class="console-narrow">
    <div class="form-card center">
      <img src="assets/images/urban-karwaa/logo.png" alt="Urban Karwaa" style="height:32px;width:auto;margin:0 auto 18px;display:block">
      <h2 style="margin:0 0 4px">Driver Login</h2>
      <p class="muted" style="margin:0 0 18px">Sign in with your registered Google account.</p>
      <?php if ($error): ?><p class="error-text"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
      <a href="<?php echo htmlspecialchars($loginUrl); ?>" class="btn block">Continue with Google</a>
    </div>
  </div>
</body>
</html>
