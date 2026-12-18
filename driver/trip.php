<?php
require_once __DIR__ . '/../includes/driver_auth.php';
require_driver();
require_once __DIR__ . '/../includes/trip_logic.php';

$routeId = $_GET['routeId'] ?? '';
$slot = $_GET['slot'] ?? '';
if (!$routeId || !$slot) { http_response_code(400); die('Missing routeId or slot.'); }

$routes = sb_select('shuttleRoutes', 'select=*&id=eq.' . urlencode($routeId));
$route = $routes[0] ?? null;
if (!$route) { http_response_code(404); die('Route not found.'); }

$userId = $_SESSION['driver']['id'];
$email = $_SESSION['driver']['email'];
$driverRecord = driver_claim($userId, $email);

$isAssigned = (!empty($route['driverId']) && $route['driverId'] === $userId)
    || (!empty($route['driverPhone']) && $driverRecord && $route['driverPhone'] === $driverRecord['phoneNumber']);
if (!$isAssigned) { http_response_code(403); die('You are not assigned to this route.'); }

$trip = trip_find_or_create($route, $slot);
$bookings = $trip ? bookings_for_trip($trip['tripId']) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($route['name']); ?> · <?php echo htmlspecialchars($slot); ?> — Driver</title>
<link rel="apple-touch-icon" sizes="180x180" href="../assets/images/urban-karwaa/logo.png" />
<link rel="icon" type="image/png" sizes="32x32" href="../assets/images/urban-karwaa/logo.png" />
<link rel="preconnect" href="https://fonts.googleapis.com/">
<link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Manrope:wght@200..800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../admin-style.css">
<style>
  #tripMap { width:100%; height:320px; border-radius:12px; overflow:hidden; border:1.5px solid var(--stone); background:var(--ivory); margin-top:10px; }
  .manifest-total { font-weight:800; padding:10px 0; }
</style>
</head>
<body class="console">
  <div class="console-topbar">
    <div class="console-topbar__brand">
      <img src="../assets/images/urban-karwaa/logo-icon.png" alt="Urban Karwaa">
      <div>
        <h1><?php echo htmlspecialchars($route['name']); ?></h1>
        <div class="muted">Departure <?php echo htmlspecialchars($slot); ?></div>
      </div>
    </div>
    <a href="../driver.php" class="btn ghost sm" style="color:#fff;border-color:rgba(255,255,255,.3)">← Back</a>
  </div>
  <div class="console-wrap">

    <div class="form-card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
      <div>
        <span id="statusBadge" class="badge orange">Scheduled</span>
        <span class="muted" id="etaText" style="margin-left:10px"></span>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button class="btn" id="startBtn">Start Trip</button>
        <button class="btn ghost" id="broadcastBtn" style="display:none">Broadcast Location</button>
        <button class="btn ghost" id="advanceBtn" style="display:none"></button>
        <button class="btn danger" id="completeBtn" style="display:none">Complete Trip</button>
      </div>
    </div>

    <div class="form-card">
      <div style="font-weight:700;margin-bottom:8px">Passenger manifest</div>
      <table class="data-table" id="manifestTable">
        <thead><tr><th>Name</th><th>Phone</th><th>Boarding</th><th>Drop</th><th>Seat</th><th>Fare</th></tr></thead>
        <tbody id="manifestBody"></tbody>
      </table>
      <div class="manifest-total" id="manifestTotal"></div>
    </div>

    <div class="form-card" id="mapCard" style="display:none">
      <div style="font-weight:700;margin-bottom:4px">Live route map</div>
      <div id="tripMap"></div>
      <div id="mapStatus" class="muted" style="font-size:12px;margin-top:6px;text-align:center"></div>
    </div>

    <div id="gpsStatus" class="muted" style="font-size:12px;margin-top:8px"></div>
  </div>

<script>
window._mapsReady = false;
window._mapsFailed = false;
window._mapsReadyCallbacks = [];
window.initMapsReady = function () {
  window._mapsReady = true;
  window._mapsReadyCallbacks.forEach(cb => cb());
  window._mapsReadyCallbacks = [];
};
window.onMapsReady = function (cb) { if (window._mapsReady) cb(); else window._mapsReadyCallbacks.push(cb); };
</script>
<script src="https://maps.googleapis.com/maps/api/js?key=<?php echo urlencode(MAPS_API_KEY); ?>&libraries=places&loading=async&callback=initMapsReady"
  onerror="window._mapsFailed = true;" async defer></script>

<script>
(function () {
  const MAPS_API_KEY = <?php echo json_encode(MAPS_API_KEY); ?>;
  const route = <?php echo json_encode($route); ?>;
  let trip = <?php echo json_encode($trip); ?>;
  let bookings = <?php echo json_encode($bookings); ?>;

  const seatLabelFromId = (id) => {
    const m = /r(\d+)s(\d+)/.exec(id || '');
    if (!m) return id || '—';
    return `${+m[1] + 1}${String.fromCharCode(65 + (+m[2]))}`;
  };
  const stopName = (id) => (route.stops.find(s => s.id === id) || {}).name || '—';
  const segmentFare = (fromId, toId) => {
    const s = route.stops.find(x => x.id === fromId);
    const v = s && s.faresTo ? s.faresTo[toId] : undefined;
    const n = parseFloat(v);
    if (!isNaN(n)) return n;
    const base = parseFloat(route.fareInr);
    return isNaN(base) ? 0 : base;
  };

  function tripProgress() {
    const stops = route.stops || [];
    if (!stops.length) return null;
    const started = trip && trip.startedAt ? trip.startedAt : null;
    if (!started) {
      return { reachedIndex: 0, nextIndex: stops.length > 1 ? 1 : 0, pos: { lat: stops[0].lat, lng: stops[0].lng }, completed: false, started: false };
    }
    const elapsedMin = (Date.now() - started) / 60000;
    let reached = Math.max(0, parseInt(trip.currentStopIndex, 10) || 0);
    for (let i = 0; i < stops.length; i++) if ((stops[i].offsetMinutes || 0) <= elapsedMin) reached = Math.max(reached, i);
    reached = Math.min(reached, stops.length - 1);
    let pos;
    if (reached >= stops.length - 1) pos = { lat: stops[reached].lat, lng: stops[reached].lng };
    else {
      const a = stops[reached], b = stops[reached + 1];
      const span = (b.offsetMinutes - a.offsetMinutes) || 1;
      const frac = Math.max(0, Math.min(1, (elapsedMin - a.offsetMinutes) / span));
      pos = { lat: a.lat + (b.lat - a.lat) * frac, lng: a.lng + (b.lng - a.lng) * frac };
    }
    const completed = elapsedMin >= (stops[stops.length - 1].offsetMinutes || 0);
    const nextIndex = Math.min(reached + 1, stops.length - 1);
    return { reachedIndex: reached, nextIndex, pos, completed, started: true };
  }

  const statusBadge = document.getElementById('statusBadge');
  const startBtn = document.getElementById('startBtn');
  const broadcastBtn = document.getElementById('broadcastBtn');
  const advanceBtn = document.getElementById('advanceBtn');
  const completeBtn = document.getElementById('completeBtn');
  const mapCard = document.getElementById('mapCard');
  const etaText = document.getElementById('etaText');

  function esc(v) {
    return String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  }

  function renderManifest() {
    const body = document.getElementById('manifestBody');
    const total = document.getElementById('manifestTotal');
    if (!bookings.length) {
      body.innerHTML = `<tr><td colspan="6" class="muted">No bookings yet.</td></tr>`;
      total.textContent = '';
      return;
    }
    let sumFare = 0;
    body.innerHTML = bookings.map(b => {
      const fare = segmentFare(b.boardingStopId, b.dropStopId);
      sumFare += fare;
      return `<tr><td>${esc(b.userName || '—')}</td><td>${esc(b.userPhone || '—')}</td><td>${esc(stopName(b.boardingStopId))}</td>
        <td>${esc(stopName(b.dropStopId))}</td><td>${esc(seatLabelFromId(b.seatId))}</td><td>₹${fare}</td></tr>`;
    }).join('');
    total.textContent = `${bookings.length} passenger${bookings.length === 1 ? '' : 's'} · ₹${sumFare} total fare`;
  }

  function renderControls() {
    const status = trip ? trip.status : 'scheduled';
    if (status === 'enroute') { statusBadge.className = 'badge blue'; statusBadge.textContent = 'En Route'; }
    else if (status === 'completed') { statusBadge.className = 'badge green'; statusBadge.textContent = 'Completed'; }
    else { statusBadge.className = 'badge orange'; statusBadge.textContent = 'Scheduled'; }

    startBtn.style.display = status === 'enroute' || status === 'completed' ? 'none' : '';
    broadcastBtn.style.display = status === 'enroute' ? '' : 'none';
    completeBtn.style.display = status === 'enroute' ? '' : 'none';
    mapCard.style.display = status === 'enroute' && route.stops.filter(s => s.lat != null && s.lng != null).length >= 2 ? '' : 'none';

    if (status === 'enroute') {
      const prog = tripProgress();
      if (prog && prog.nextIndex < route.stops.length && !prog.completed) {
        advanceBtn.style.display = '';
        advanceBtn.textContent = `Reached ${route.stops[prog.nextIndex].name}`;
        advanceBtn.onclick = () => advanceTrip(prog.nextIndex);
      } else {
        advanceBtn.style.display = 'none';
      }
    } else {
      advanceBtn.style.display = 'none';
    }
  }

  async function refreshState() {
    try {
      const res = await fetch(`../api/driver-trip-state.php?tripId=${encodeURIComponent(trip.tripId)}`);
      const data = await res.json();
      if (data.trip) trip = data.trip;
      bookings = data.bookings || [];
      renderManifest();
      renderControls();
      updateMap();
    } catch (e) { /* ignore transient network errors */ }
  }

  async function postJson(url, body) {
    const res = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
    return res.json();
  }

  startBtn.onclick = async () => {
    startBtn.disabled = true;
    try {
      const r = await postJson('../api/driver-trip-start.php', { routeId: route.id, slot: <?php echo json_encode($slot); ?> });
      if (r.error) throw new Error(r.error);
      await refreshState();
    } catch (e) { alert(e.message || 'Could not start trip'); }
    startBtn.disabled = false;
  };

  async function advanceTrip(stopIndex) {
    try {
      await postJson('../api/driver-trip-advance.php', { tripId: trip.tripId, stopIndex });
      await refreshState();
    } catch (e) { alert('Could not update stop'); }
  }

  completeBtn.onclick = async () => {
    if (!confirm('Mark this trip as completed?')) return;
    try {
      await postJson('../api/driver-trip-complete.php', { tripId: trip.tripId });
      await refreshState();
    } catch (e) { alert('Could not complete trip'); }
  };

  // ---- GPS broadcast: watch position, snap to nearest road, push to server ----
  let watchId = null;
  const gpsStatus = document.getElementById('gpsStatus');
  broadcastBtn.onclick = () => {
    if (watchId !== null) {
      navigator.geolocation.clearWatch(watchId);
      watchId = null;
      broadcastBtn.textContent = 'Broadcast Location';
      broadcastBtn.classList.remove('danger');
      gpsStatus.textContent = '';
      return;
    }
    if (!navigator.geolocation) { alert('Geolocation not supported on this device.'); return; }
    broadcastBtn.textContent = 'Stop Broadcasting';
    broadcastBtn.classList.add('danger');
    watchId = navigator.geolocation.watchPosition(async (pos) => {
      let lat = pos.coords.latitude, lng = pos.coords.longitude;
      try {
        const r = await fetch(`https://roads.googleapis.com/v1/nearestRoads?points=${lat},${lng}&key=${MAPS_API_KEY}`);
        const j = await r.json();
        if (j.snappedPoints && j.snappedPoints[0]) {
          lat = j.snappedPoints[0].location.latitude;
          lng = j.snappedPoints[0].location.longitude;
        }
      } catch (e) { /* Roads API optional — fall back to raw GPS */ }
      trip.currentLat = lat; trip.currentLng = lng;
      gpsStatus.textContent = `Broadcasting: ${lat.toFixed(5)}, ${lng.toFixed(5)} · accuracy ${Math.round(pos.coords.accuracy)}m`;
      postJson('../api/driver-location.php', { tripId: trip.tripId, lat, lng }).catch(() => {});
      updateMap();
    }, (err) => { gpsStatus.textContent = 'GPS error: ' + err.message; }, { enableHighAccuracy: true, maximumAge: 5000 });
  };

  // ---- Live map ----
  let map = null, directionsRenderer = null, markers = [], shuttleMarker = null;
  const mapStatus = document.getElementById('mapStatus');

  function updateMap() {
    if (mapCard.style.display === 'none') return;
    if (window._mapsFailed) { mapStatus.textContent = 'Google Maps failed to load.'; return; }
    if (!window.google || !window.google.maps) { window.onMapsReady(updateMap); return; }
    const coords = route.stops.filter(s => s.lat != null && s.lng != null);
    if (coords.length < 2) return;

    if (!map) {
      map = new google.maps.Map(document.getElementById('tripMap'), {
        center: { lat: coords[0].lat, lng: coords[0].lng }, zoom: 12,
        mapTypeControl: false, streetViewControl: false, fullscreenControl: true,
      });
      directionsRenderer = new google.maps.DirectionsRenderer({
        map, suppressMarkers: true, polylineOptions: { strokeColor: '#D06A48', strokeOpacity: 0.85, strokeWeight: 5 },
      });
      const request = {
        origin: coords[0], destination: coords[coords.length - 1],
        waypoints: coords.slice(1, -1).map(s => ({ location: { lat: s.lat, lng: s.lng }, stopover: true })),
        travelMode: google.maps.TravelMode.DRIVING,
      };
      new google.maps.DirectionsService().route(request, (result, status) => {
        if (status === 'OK') directionsRenderer.setDirections(result);
      });
      const bounds = new google.maps.LatLngBounds();
      coords.forEach(s => bounds.extend({ lat: s.lat, lng: s.lng }));
      map.fitBounds(bounds);
    }

    const prog = tripProgress();
    markers.forEach(m => m.setMap(null));
    markers = coords.map((s, i) => {
      const idx = route.stops.indexOf(s);
      let color = '#8A8580';
      if (prog && idx <= prog.reachedIndex) color = '#2E7D32';
      else if (prog && idx === prog.nextIndex) color = '#D06A48';
      return new google.maps.Marker({
        position: { lat: s.lat, lng: s.lng }, map, title: s.name,
        icon: { path: google.maps.SymbolPath.CIRCLE, scale: 8, fillColor: color, fillOpacity: 1, strokeColor: '#fff', strokeWeight: 2 },
      });
    });

    const shuttlePos = (trip.currentLat != null && trip.currentLng != null)
      ? { lat: trip.currentLat, lng: trip.currentLng }
      : (prog ? prog.pos : coords[0]);
    if (shuttlePos) {
      if (!shuttleMarker) {
        shuttleMarker = new google.maps.Marker({
          position: shuttlePos, map,
          label: { text: '🚌', fontSize: '18px' },
          icon: { path: google.maps.SymbolPath.CIRCLE, scale: 0 },
        });
      } else {
        shuttleMarker.setPosition(shuttlePos);
      }
    }

    if (prog && prog.nextIndex < coords.length && trip.status === 'enroute') {
      const dest = route.stops[prog.nextIndex];
      new google.maps.DistanceMatrixService().getDistanceMatrix({
        origins: [shuttlePos], destinations: [{ lat: dest.lat, lng: dest.lng }],
        travelMode: google.maps.TravelMode.DRIVING,
      }, (res, status) => {
        if (status === 'OK' && res.rows[0] && res.rows[0].elements[0] && res.rows[0].elements[0].status === 'OK') {
          etaText.textContent = `ETA to ${dest.name}: ${res.rows[0].elements[0].duration.text}`;
        }
      });
    } else {
      etaText.textContent = '';
    }
  }

  renderManifest();
  renderControls();
  window.onMapsReady(updateMap);
  setInterval(refreshState, 4000);
})();
</script>
</body>
</html>
