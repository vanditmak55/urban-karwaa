<?php
require_once __DIR__ . '/../includes/driver_auth.php';
require_driver();
require_once __DIR__ . '/../includes/trip_logic.php';

header('Content-Type: application/json');
$data = json_decode(file_get_contents('php://input'), true) ?: [];
$routeId = $data['routeId'] ?? '';
$slot = $data['slot'] ?? '';
if (!$routeId || !$slot) { http_response_code(400); echo json_encode(['error' => 'routeId and slot required']); exit; }

try {
    $routes = sb_select('shuttleRoutes', 'select=*&id=eq.' . urlencode($routeId));
    $route = $routes[0] ?? null;
    if (!$route) { http_response_code(404); echo json_encode(['error' => 'Route not found']); exit; }

    if (!driver_can_access_route($route)) { http_response_code(403); echo json_encode(['error' => 'You are not assigned to this route.']); exit; }

    $userId = $_SESSION['driver']['id'];
    $driverRows = sb_select('drivers', 'select=*&id=eq.' . urlencode($userId));
    $driver = $driverRows[0] ?? null;

    $tripId = trip_start_for_route(
        $route, $slot, $userId,
        $driver['shuttleDriverName'] ?? ($route['driverName'] ?? ''),
        $driver['phoneNumber'] ?? ($route['driverPhone'] ?? ''),
        $driver['vehicleDetails'] ?? ($route['vehicleDetails'] ?? ''),
        $driver['seatLayout'] ?? ($route['seatLayout'] ?? DUMMY_SEAT_LAYOUT)
    );
    echo json_encode(['tripId' => $tripId]);
} catch (Exception $e) {
    http_response_code(500);
    error_log($e->getMessage());
    echo json_encode(['error' => 'Something went wrong. Please try again.']);
}
