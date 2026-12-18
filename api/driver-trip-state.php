<?php
require_once __DIR__ . '/../includes/driver_auth.php';
require_driver();
require_once __DIR__ . '/../includes/trip_logic.php';

header('Content-Type: application/json');
$tripId = $_GET['tripId'] ?? '';
if (!$tripId) { http_response_code(400); echo json_encode(['error' => 'tripId required']); exit; }

try {
    driver_require_trip($tripId);
    $trip = trip_get($tripId);
    $bookings = $trip ? bookings_for_trip($tripId) : [];
    echo json_encode(['trip' => $trip, 'bookings' => $bookings]);
} catch (Exception $e) {
    http_response_code(500);
    error_log($e->getMessage());
    echo json_encode(['error' => 'Something went wrong. Please try again.']);
}
