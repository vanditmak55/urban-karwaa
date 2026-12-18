<?php
require_once __DIR__ . '/includes/admin_auth.php';
require_admin();
header('Location: admin/routes.php');
exit;
