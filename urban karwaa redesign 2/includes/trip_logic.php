<?php
// Urban Karwaa — trip business logic shared by driver.php, driver/trip.php,
// and the api/driver-trip-*.php endpoints. Mirrors js/api.js's `trips` object.

require_once __DIR__ . '/supabase.php';

const DUMMY_SEAT_LAYOUT = [2, 2, 2, 2, 2, 3];
const DUMMY_VEHICLE = 'Urban Karwaa Shuttle · 13-seater';

function trip_now_ms() {
    return (int) (microtime(true) * 1000);
}

function trip_find_active($routeId, $slot) {
    $rows = sb_select('shuttleTrips', 'select=*&routeId=eq.' . urlencode($routeId) . '&departureSlot=eq.' . urlencode($slot));
    foreach ($rows as $t) {
        if (($t['status'] ?? '') === 'scheduled' || ($t['status'] ?? '') === 'enroute') return $t;
    }
    return null;
}

// Returns the active trip for a route+slot, creating a scheduled one from the
// route's assigned vehicle if needed.
function trip_find_or_create($route, $slot) {
    $existing = trip_find_active($route['id'], $slot);
    if ($existing) {
        if (empty($existing['seatLayout'])) $existing['seatLayout'] = DUMMY_SEAT_LAYOUT;
        return $existing;
    }
    $layout = !empty($route['seatLayout']) ? $route['seatLayout'] : DUMMY_SEAT_LAYOUT;
    $tripId = sb_uuid4();
    sb_insert('shuttleTrips', [
        'tripId' => $tripId, 'routeId' => $route['id'], 'departureSlot' => $slot,
        'driverId' => $route['driverId'] ?? '', 'driverName' => $route['driverName'] ?? '',
        'driverPhone' => $route['driverPhone'] ?? '', 'vehicleDetails' => $route['vehicleDetails'] ?? DUMMY_VEHICLE,
        'status' => 'scheduled', 'currentStopIndex' => 0, 'seatLayout' => $layout, 'startedAt' => null,
    ]);
    sb_update('shuttleBookings',
        'routeId=eq.' . urlencode($route['id']) . '&departureSlot=eq.' . urlencode($slot) . '&tripId=eq.&status=eq.booked',
        ['tripId' => $tripId]);
    $rows = sb_select('shuttleTrips', 'select=*&tripId=eq.' . urlencode($tripId));
    return $rows[0] ?? null;
}

function trip_get($tripId) {
    $rows = sb_select('shuttleTrips', 'select=*&tripId=eq.' . urlencode($tripId));
    return $rows[0] ?? null;
}

// Driver goes on duty: reuse the scheduled trip if one exists (mark enroute +
// start time), otherwise create one enroute directly.
function trip_start_for_route($route, $slot, $driverId, $driverName, $driverPhone, $vehicleDetails, $seatLayout) {
    $existing = trip_find_active($route['id'], $slot);
    if ($existing) {
        sb_update('shuttleTrips', 'tripId=eq.' . urlencode($existing['tripId']), [
            'status' => 'enroute',
            'startedAt' => $existing['startedAt'] ?: trip_now_ms(),
            'driverId' => $driverId, 'driverName' => $driverName, 'driverPhone' => $driverPhone,
            'vehicleDetails' => $vehicleDetails,
            'seatLayout' => !empty($existing['seatLayout']) ? $existing['seatLayout'] : $seatLayout,
        ]);
        sb_update('shuttleBookings',
            'routeId=eq.' . urlencode($route['id']) . '&departureSlot=eq.' . urlencode($slot) . '&tripId=eq.&status=eq.booked',
            ['tripId' => $existing['tripId']]);
        return $existing['tripId'];
    }
    $tripId = sb_uuid4();
    sb_insert('shuttleTrips', [
        'tripId' => $tripId, 'routeId' => $route['id'], 'departureSlot' => $slot,
        'driverId' => $driverId, 'driverName' => $driverName, 'driverPhone' => $driverPhone,
        'vehicleDetails' => $vehicleDetails, 'status' => 'enroute', 'currentStopIndex' => 0,
        'seatLayout' => $seatLayout, 'startedAt' => trip_now_ms(),
    ]);
    sb_update('shuttleBookings',
        'routeId=eq.' . urlencode($route['id']) . '&departureSlot=eq.' . urlencode($slot) . '&tripId=eq.&status=eq.booked',
        ['tripId' => $tripId]);
    return $tripId;
}

function trip_update_location($tripId, $lat, $lng) {
    sb_update('shuttleTrips', 'tripId=eq.' . urlencode($tripId), ['currentLat' => $lat, 'currentLng' => $lng]);
}

function trip_advance($tripId, $stopIndex) {
    sb_update('shuttleTrips', 'tripId=eq.' . urlencode($tripId), ['currentStopIndex' => $stopIndex]);
}

function trip_complete($tripId) {
    sb_update('shuttleTrips', 'tripId=eq.' . urlencode($tripId), ['status' => 'completed']);
}

function bookings_for_trip($tripId) {
    $rows = sb_select('shuttleBookings', 'select=*&tripId=eq.' . urlencode($tripId));
    $rows = array_values(array_filter($rows, function ($b) { return ($b['status'] ?? '') !== 'cancelled'; }));
    usort($rows, function ($a, $b) { return ($a['createdAt'] ?? 0) <=> ($b['createdAt'] ?? 0); });
    return $rows;
}

// Fare for a pickup->drop segment: per-segment price on the pickup stop's
// faresTo map, falling back to the route's base fareInr, then 0.
function segment_fare($route, $fromId, $toId) {
    foreach (($route['stops'] ?? []) as $s) {
        if ($s['id'] === $fromId) {
            if (isset($s['faresTo'][$toId]) && is_numeric($s['faresTo'][$toId])) return (float) $s['faresTo'][$toId];
            break;
        }
    }
    return is_numeric($route['fareInr'] ?? null) ? (float) $route['fareInr'] : 0;
}

function seat_label_from_id($id) {
    if (!$id || !preg_match('/r(\d+)s(\d+)/', $id, $m)) return $id ?: '—';
    return ((int) $m[1] + 1) . chr(65 + (int) $m[2]);
}

function stop_name($route, $stopId) {
    foreach (($route['stops'] ?? []) as $s) if ($s['id'] === $stopId) return $s['name'];
    return '—';
}
