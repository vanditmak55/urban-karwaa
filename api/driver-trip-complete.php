<?php
require_once __DIR__ . '/../includes/driver_auth.php';
require_driver();
require_once __DIR__ . '/../includes/trip_logic.php';

header('Content-Type: application/json');
$data = json_decode(file_get_contents('php://input'), true) ?: [];
$tripId = $data['tripId'] ?? '';
if (!$tripId) { http_response_code(400); echo json_encode(['error' => 'tripId required']); exit; }

try {
    driver_require_trip($tripId);
    trip_complete($tripId);
    echo json_encode(['ok' => true]);
} catch (Exception $e) {
    http_response_code(500);
    error_log($e->getMessage());
    echo json_encode(['error' => 'Something went wrong. Please try again.']);
}
