<?php
require_once __DIR__ . '/includes/admin_auth.php';

if (!empty($_SESSION['is_admin'])) {
    header('Location: admin.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    if (!rate_limit('admin_login', 10, 900)) {
        $error = 'Too many attempts. Please wait 15 minutes and try again.';
    } elseif (admin_attempt_login($email, $password)) {
        header('Location: admin.php');
        exit;
    } else {
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — Urban Karwaa</title>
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
      <h2 style="margin:0 0 4px">Admin Login</h2>
      <p class="muted" style="margin:0 0 18px">Sign in to manage Urban Karwaa.</p>
      <?php if ($error): ?><p class="error-text"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
      <form method="post" style="text-align:left">
        <label class="field"><span>Email</span><input type="email" name="email" required autofocus></label>
        <label class="field"><span>Password</span><input type="password" name="password" required></label>
        <button type="submit" class="btn block">Login</button>
      </form>
    </div>
  </div>
</body>
</html>
