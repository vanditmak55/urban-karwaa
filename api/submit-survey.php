<?php
require_once __DIR__ . '/../includes/supabase.php';

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/security.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}
if (!rate_limit('survey', 5, 600)) {
    http_response_code(429);
    echo json_encode(['error' => 'Too many requests. Please try again in a few minutes.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true) ?: [];
$field = static fn ($key, $max) => is_string($data[$key] ?? null) ? mb_substr(trim($data[$key]), 0, $max) : '';

$name = $field('name', 100);
$email = $field('email', 150);
$phone = $field('mobile', 20);
$pickup = $field('pickup', 200);
$drop = $field('drop', 200);
$notes = $field('needs', 2000);

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Please enter a valid email address.']);
    exit;
}

if (!$name || !$email || !$phone || !$pickup || !$drop) {
    http_response_code(400);
    echo json_encode(['error' => 'Name, email, mobile, pickup, and drop location are required.']);
    exit;
}

try {
    sb_insert('surveys', [
        'id' => sb_uuid4(),
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'pickupLocation' => $pickup,
        'dropLocation' => $drop,
        'notes' => $notes,
        'createdAt' => (int) (microtime(true) * 1000),
    ]);
    echo json_encode(['ok' => true]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Something went wrong. Please try again.']);
}
