<?php
require_once __DIR__ . '/../includes/supabase.php';

header('Content-Type: application/json');
$data = json_decode(file_get_contents('php://input'), true) ?: [];

$name = trim($data['name'] ?? '');
$email = trim($data['email'] ?? '');
$phone = trim($data['mobile'] ?? '');
$pickup = trim($data['pickup'] ?? '');
$drop = trim($data['drop'] ?? '');
$notes = trim($data['needs'] ?? '');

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
