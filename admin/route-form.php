<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_admin();
require_once __DIR__ . '/../includes/supabase.php';

const RF_VEHICLE_TYPES = ['Sedan', 'SUV', 'Van', 'Tempo Traveller', 'Minibus', 'Bus'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payload'])) {
    $data = json_decode($_POST['payload'], true);
    $error = null;
    if (!$data || empty($data['name'])) $error = 'Route name required.';
    elseif (empty($data['departureSlots'])) $error = 'Add at least one departure time.';
    elseif (count($data['stops'] ?? []) < 2) $error = 'Add at least two stops.';

    if (!$error) {
        $row = [
            'id' => $data['id'] ?: sb_uuid4(),
            'name' => trim($data['name']),
            'description' => trim($data['description'] ?? ''),
            'fareInr' => floatval($data['fareInr'] ?? 0),
            'departureSlots' => $data['departureSlots'],
            'stops' => $data['stops'],
            'driverId' => $data['driverId'] ?? '',
            'driverName' => $data['driverName'] ?? '',
            'driverPhone' => $data['driverPhone'] ?? '',
            'vehicleDetails' => $data['vehicleDetails'] ?? '',
            'plateNumber' => $data['plateNumber'] ?? '',
            'seatLayout' => $data['seatLayout'] ?? [],
        ];
        sb_upsert('shuttleRoutes', $row);
        header('Location: routes.php');
        exit;
    }
}

$editId = $_GET['id'] ?? null;
$route = null;
if ($editId) {
    $rows = sb_select('shuttleRoutes', 'select=*&id=eq.' . urlencode($editId));
    $route = $rows[0] ?? null;
}
$isEdit = !!$route;

$allDrivers = sb_select('drivers', 'select=*&order=shuttleDriverName.asc');
$drivers = array_values(array_filter($allDrivers, function ($d) { return !empty($d['shuttleDriverName']); }));

$pageTitle = ($isEdit ? 'Edit route' : 'Add route') . ' — Admin';
$activeTab = 'routes';
require __DIR__ . '/../includes/admin_nav.php';
?>

<h2 style="margin-top:0"><?php echo $isEdit ? 'Edit route' : 'Add route'; ?></h2>
<?php if (!empty($error)): ?><p class="error-text"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>

<div class="form-card">
  <label class="field"><span>Route name</span><input id="rn" value="<?php echo htmlspecialchars($route['name'] ?? ''); ?>"></label>
  <label class="field"><span>Description</span><input id="rd" value="<?php echo htmlspecialchars($route['description'] ?? ''); ?>"></label>
  <label class="field"><span>Fare (₹) — optional</span><input id="rf" type="number" value="<?php echo htmlspecialchars($route['fareInr'] ?? ''); ?>"></label>
  <label class="field"><span>Departure times (comma separated, e.g. 08:00,09:30)</span><input id="rsl" value="<?php echo htmlspecialchars(implode(',', $route['departureSlots'] ?? [])); ?>"></label>

  <div style="font-weight:700;margin:10px 0 6px">Stops (name · optional lat/lng · minutes-from-start)</div>
  <div id="stops"></div>
  <button type="button" class="btn ghost sm" id="addStop">+ Add stop</button>

  <div style="margin-top:12px">
    <div style="font-size:11px;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--dark-soft);margin-bottom:6px">Route preview</div>
    <div id="adminRouteMap" style="width:100%;height:300px;border-radius:12px;overflow:hidden;border:1.5px solid var(--stone);background:var(--ivory)"></div>
    <div id="adminRouteMapStatus" class="muted" style="font-size:12px;margin-top:6px;text-align:center">Choose stops from search to draw the route.</div>
  </div>

  <div style="font-weight:700;margin:16px 0 4px">Segment prices (pickup → drop, ₹) — optional</div>
  <div class="muted" style="font-size:12px;margin-bottom:8px">Set a price per pickup→drop pair. Leave blank to use the base fare above.</div>
  <div id="fares"></div>

  <hr style="margin:16px 0;border:none;border-top:1px solid var(--stone)">
  <div style="font-weight:700;margin:0 0 8px">Assign driver &amp; vehicle</div>
  <div style="display:flex;gap:18px;margin-bottom:12px;flex-wrap:wrap">
    <label style="display:flex;align-items:center;gap:6px;font-size:13.5px"><input type="radio" name="drvMode" value="existing" style="width:auto"> Select registered driver</label>
    <label style="display:flex;align-items:center;gap:6px;font-size:13.5px"><input type="radio" name="drvMode" value="manual" style="width:auto"> Add driver details</label>
  </div>
  <div id="modeExisting">
    <label class="field"><span>Driver</span>
      <select id="drv">
        <option value="">— Unassigned —</option>
        <?php foreach ($drivers as $d): ?>
          <option value="<?php echo htmlspecialchars($d['id']); ?>" <?php echo (($route['driverId'] ?? '') === $d['id']) ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($d['shuttleDriverName']); ?><?php echo $d['vehicleDetails'] ? ' · ' . htmlspecialchars($d['vehicleDetails']) : ''; ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <div id="drvInfo" class="muted" style="font-size:12.5px;margin-bottom:6px"></div>
    <?php if (!$drivers): ?><div class="muted" style="font-size:12.5px">No registered drivers yet. Switch to "Add driver details" to enter them manually.</div><?php endif; ?>
  </div>
  <div id="modeManual" style="display:none">
    <label class="field"><span>Driver name</span><input id="mName" value="<?php echo htmlspecialchars((empty($route['driverId']) ? ($route['driverName'] ?? '') : '')); ?>"></label>
    <label class="field"><span>Phone number</span><input id="mPhone" value="<?php echo htmlspecialchars((empty($route['driverId']) ? ($route['driverPhone'] ?? '') : '')); ?>"></label>
    <label class="field"><span>Vehicle type</span>
      <select id="mType">
        <?php foreach (RF_VEHICLE_TYPES as $vt): ?>
          <option <?php echo $vt === 'Minibus' ? 'selected' : ''; ?>><?php echo $vt; ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="field"><span>Brand (optional)</span><input id="mBrand" placeholder="e.g. Force Traveller"></label>
    <label class="field"><span>Plate number</span><input id="mPlate" placeholder="GJ01AB1234" value="<?php echo htmlspecialchars((empty($route['driverId']) ? ($route['plateNumber'] ?? '') : '')); ?>"></label>
    <label class="field"><span>Seats per row (comma separated)</span>
      <input id="mRows" value="<?php echo htmlspecialchars((empty($route['driverId']) && !empty($route['seatLayout'])) ? implode(',', $route['seatLayout']) : '2,2,2,2,2,3'); ?>">
    </label>
    <div id="mSeatInfo" class="muted" style="font-size:12.5px"></div>
  </div>

  <div style="display:flex;gap:10px;margin-top:10px">
    <button type="button" class="btn" id="save">Save</button>
    <a href="routes.php" class="btn ghost">Cancel</a>
  </div>
</div>

<form method="post" id="submitForm" style="display:none">
  <input type="hidden" name="payload" id="payload">
</form>

<script>
window._mapsReady = false;
window._mapsFailed = false;
window._mapsReadyCallbacks = [];
window.initMapsReady = function () {
  window._mapsReady = true;
  window._mapsReadyCallbacks.forEach(function (cb) { cb(); });
  window._mapsReadyCallbacks = [];
};
window.onMapsReady = function (cb) {
  if (window._mapsReady) cb(); else window._mapsReadyCallbacks.push(cb);
};
</script>
<script src="https://maps.googleapis.com/maps/api/js?key=<?php echo urlencode(MAPS_API_KEY); ?>&libraries=places&loading=async&callback=initMapsReady"
  onerror="window._mapsFailed = true; var s = document.getElementById('adminRouteMapStatus'); if (s) s.textContent = 'Google Maps failed to load — check the API key in includes/config.php (billing, enabled APIs, referrer restrictions).';"
  async defer></script>

<script>
(function () {
  const routeId = <?php echo json_encode($route['id'] ?? ''); ?>;
  const driversData = <?php echo json_encode($drivers); ?>;
  const existingStops = <?php echo json_encode($route['stops'] ?? []); ?>;
  const existingDriverId = <?php echo json_encode($route['driverId'] ?? ''); ?>;

  const VEHICLE_TYPES = <?php echo json_encode(RF_VEHICLE_TYPES); ?>;
  const parseRows = (s) => (s || '').split(',').map(x => parseInt(x.trim(), 10)).filter(n => n > 0);
  const composeVehicle = ({ type, brand, seats, plate }) => {
    const parts = [];
    if (type) parts.push(type);
    if (brand) parts.push(brand);
    if (seats > 0) parts.push(`${seats}-seater`);
    if (plate) parts.push(plate.toUpperCase());
    return parts.join(' · ');
  };

  let _uid = 0;
  const mkUid = () => `u${_uid++}`;
  let stops = existingStops.map(s => ({ ...s, _uid: mkUid() }));
  if (!stops.length) stops = [{ id: '', name: '', lat: '', lng: '', offsetMinutes: 0, _uid: mkUid() },
                               { id: '', name: '', lat: '', lng: '', offsetMinutes: 0, _uid: mkUid() }];
  const fares = {};
  for (let i = 0; i < existingStops.length; i++)
    for (let j = i + 1; j < existingStops.length; j++) {
      const v = existingStops[i] && existingStops[i].faresTo ? existingStops[i].faresTo[existingStops[j].id] : undefined;
      if (v != null) fares[`${stops[i]._uid}|${stops[j]._uid}`] = String(v);
    }

  const stopsBox = document.getElementById('stops');
  const faresBox = document.getElementById('fares');
  const routeMapEl = document.getElementById('adminRouteMap');
  const routeMapStatus = document.getElementById('adminRouteMapStatus');
  let routeMap = null, routeDirectionsRenderer = null, routeLine = null, routeMarkers = [];
  let routePreviewWaitingForMaps = false;

  const stopCoords = () => stops
    .map(s => ({ ...s, lat: parseFloat(s.lat), lng: parseFloat(s.lng) }))
    .filter(s => (s.name || '').trim() && !isNaN(s.lat) && !isNaN(s.lng));

  const clearRoutePreview = () => {
    routeMarkers.forEach(m => m.setMap(null));
    routeMarkers = [];
    if (routeLine) { routeLine.setMap(null); routeLine = null; }
    if (routeDirectionsRenderer) routeDirectionsRenderer.set('directions', null);
  };

  const updateRoutePreview = () => {
    const coords = stopCoords();
    if (!coords.length) {
      routeMapStatus.textContent = 'Choose stops from search to draw the route.';
      if (routeMap) clearRoutePreview();
      return;
    }
    if (window._mapsFailed) return;
    if (!window.google || !window.google.maps) {
      if (!routePreviewWaitingForMaps) {
        routePreviewWaitingForMaps = true;
        window.onMapsReady(() => { routePreviewWaitingForMaps = false; updateRoutePreview(); });
      }
      return;
    }
    if (!routeMap) {
      routeMap = new google.maps.Map(routeMapEl, {
        center: { lat: coords[0].lat, lng: coords[0].lng }, zoom: 12,
        mapTypeControl: false, streetViewControl: false, fullscreenControl: true,
      });
      routeDirectionsRenderer = new google.maps.DirectionsRenderer({
        map: routeMap, suppressMarkers: true,
        polylineOptions: { strokeColor: '#D06A48', strokeOpacity: 0.85, strokeWeight: 5 },
      });
    }
    clearRoutePreview();
    const bounds = new google.maps.LatLngBounds();
    coords.forEach((s, i) => {
      const pos = { lat: s.lat, lng: s.lng };
      bounds.extend(pos);
      routeMarkers.push(new google.maps.Marker({
        position: pos, map: routeMap, title: s.name,
        label: { text: String(i + 1), color: '#fff', fontSize: '11px', fontWeight: '800' },
        icon: {
          path: google.maps.SymbolPath.CIRCLE,
          scale: i === 0 || i === coords.length - 1 ? 10 : 8,
          fillColor: i === 0 ? '#232220' : i === coords.length - 1 ? '#D06A48' : '#8A8580',
          fillOpacity: 1, strokeColor: '#fff', strokeWeight: 2,
        },
      }));
    });
    routeMap.fitBounds(bounds);
    if (coords.length === 1) {
      routeMap.setZoom(14);
      routeMapStatus.textContent = 'Add one more mapped stop to draw the driving route.';
      return;
    }
    const request = {
      origin: { lat: coords[0].lat, lng: coords[0].lng },
      destination: { lat: coords[coords.length - 1].lat, lng: coords[coords.length - 1].lng },
      waypoints: coords.slice(1, -1).map(s => ({ location: { lat: s.lat, lng: s.lng }, stopover: true })),
      travelMode: google.maps.TravelMode.DRIVING,
      optimizeWaypoints: false,
    };
    new google.maps.DirectionsService().route(request, (result, status) => {
      if (!routeMap) return;
      if (status === 'OK') {
        routeDirectionsRenderer.setDirections(result);
        routeMapStatus.textContent = `${coords.length} mapped stops · driving route ready.`;
      } else {
        routeLine = new google.maps.Polyline({
          path: coords.map(s => ({ lat: s.lat, lng: s.lng })),
          strokeColor: '#D06A48', strokeOpacity: 0.65, strokeWeight: 4, map: routeMap,
        });
        routeMapStatus.textContent = `${coords.length} mapped stops · showing direct preview.`;
      }
    });
  };

  function esc(v) {
    return String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  }

  const drawFares = () => {
    let html = '';
    for (let i = 0; i < stops.length; i++)
      for (let j = i + 1; j < stops.length; j++) {
        const a = stops[i], b = stops[j];
        if (!(a.name || '').trim() || !(b.name || '').trim()) continue;
        const key = `${a._uid}|${b._uid}`;
        html += `<div style="display:flex;gap:8px;align-items:center;margin-bottom:6px">
          <span style="flex:1;font-size:13px">${esc(a.name)} → ${esc(b.name)}</span>
          <input type="number" min="0" placeholder="₹" value="${esc(fares[key])}" data-fk="${key}" style="width:120px"></div>`;
      }
    faresBox.innerHTML = html || `<div class="muted" style="font-size:12px">Add at least two named stops to set segment prices.</div>`;
    faresBox.querySelectorAll('input[data-fk]').forEach(inp => inp.oninput = () => {
      const v = inp.value.trim();
      if (v === '') delete fares[inp.dataset.fk]; else fares[inp.dataset.fk] = v;
    });
  };

  const drawStops = () => {
    stopsBox.innerHTML = '';
    stops.forEach((s, i) => {
      const row = document.createElement('div');
      row.style.cssText = 'display:flex;gap:6px;margin-bottom:8px;align-items:center;flex-wrap:wrap';
      row.innerHTML = `
        <span class="muted" style="min-width:16px">${i + 1}</span>
        <input placeholder="Stop name (type to search)" value="${esc(s.name)}" data-f="name" style="flex:2;min-width:180px">
        <input placeholder="Lat" value="${esc(s.lat)}" data-f="lat" style="flex:1;min-width:90px">
        <input placeholder="Lng" value="${esc(s.lng)}" data-f="lng" style="flex:1;min-width:90px">
        <input placeholder="ETA min" value="${esc(s.offsetMinutes ?? 0)}" data-f="offsetMinutes" style="width:80px">
        <button type="button" class="btn sm danger" data-del>✕</button>`;

      row.querySelectorAll('input[data-f]').forEach(inp => {
        if (inp.dataset.f === 'name') return;
        inp.oninput = () => { s[inp.dataset.f] = inp.value; updateRoutePreview(); };
      });

      const nameInp = row.querySelector('[data-f="name"]');
      const attachAutocomplete = () => {
        if (!window.google || !window.google.maps || !window.google.maps.places) return;
        const ac = new google.maps.places.Autocomplete(nameInp, {
          componentRestrictions: { country: 'in' },
          fields: ['name', 'geometry', 'formatted_address'],
        });
        ac.addListener('place_changed', () => {
          const place = ac.getPlace();
          s.name = place.name || nameInp.value;
          nameInp.value = s.name;
          if (place.geometry && place.geometry.location) {
            s.lat = place.geometry.location.lat();
            s.lng = place.geometry.location.lng();
            row.querySelector('[data-f="lat"]').value = s.lat.toFixed(6);
            row.querySelector('[data-f="lng"]').value = s.lng.toFixed(6);
          }
          drawFares(); updateRoutePreview();
        });
      };
      window.onMapsReady(attachAutocomplete);
      nameInp.oninput = () => { s.name = nameInp.value; drawFares(); updateRoutePreview(); };

      row.querySelector('[data-del]').onclick = () => {
        if (stops.length > 1) { stops.splice(i, 1); for (const k in fares) delete fares[k]; drawStops(); updateRoutePreview(); }
      };
      stopsBox.appendChild(row);
    });
    drawFares();
    updateRoutePreview();
  };
  drawStops();

  document.getElementById('addStop').onclick = () => {
    stops.push({ id: '', name: '', lat: '', lng: '', offsetMinutes: 0, _uid: mkUid() });
    drawStops(); updateRoutePreview();
  };

  const drvSel = document.getElementById('drv');
  const drvInfo = document.getElementById('drvInfo');
  const showDrv = () => {
    const d = driversData.find(x => x.id === drvSel.value);
    drvInfo.innerHTML = d
      ? `Phone: ${esc(d.phoneNumber || '—')} · Vehicle: ${esc(d.vehicleDetails || '—')} · ${(d.seatLayout || []).reduce((a, b) => a + b, 0)} seats`
      : 'Unassigned — this route will not appear for any driver until you assign one.';
  };
  drvSel.onchange = showDrv; showDrv();

  const modeExisting = document.getElementById('modeExisting');
  const modeManual = document.getElementById('modeManual');
  const radios = [...document.querySelectorAll('input[name="drvMode"]')];
  const setMode = (m) => {
    modeExisting.style.display = m === 'existing' ? '' : 'none';
    modeManual.style.display = m === 'manual' ? '' : 'none';
  };
  radios.forEach(r => r.onchange = () => setMode(r.value));
  const initMode = (routeId && !existingDriverId && (document.getElementById('mName').value || document.getElementById('mRows').value !== '2,2,2,2,2,3'))
    ? 'manual' : 'existing';
  (radios.find(r => r.value === initMode) || radios[0]).checked = true;
  setMode(initMode);

  const mRows = document.getElementById('mRows');
  const mSeatInfo = document.getElementById('mSeatInfo');
  const showSeats = () => {
    const rows = parseRows(mRows.value);
    const total = rows.reduce((a, b) => a + b, 0);
    mSeatInfo.textContent = rows.length ? `${total} seats · ${rows.length} rows` : 'Enter seats per row, e.g. 2,2,2,2,2,3';
  };
  mRows.oninput = showSeats; showSeats();

  document.getElementById('save').onclick = () => {
    const name = document.getElementById('rn').value.trim();
    const slotsArr = document.getElementById('rsl').value.split(',').map(x => x.trim()).filter(Boolean);
    const valid = stops.filter(s => (s.name || '').trim());
    if (!name) return alert('Route name required.');
    if (!slotsArr.length) return alert('Add at least one departure time.');
    if (!slotsArr.every(s => /^\d{1,2}:\d{2}$/.test(s))) return alert('Times must be HH:mm (e.g. 08:30).');
    if (valid.length < 2) return alert('Add at least two stops.');
    const offsets = valid.map(s => parseInt(s.offsetMinutes, 10) || 0);
    for (let i = 1; i < offsets.length; i++) if (offsets[i] < offsets[i - 1]) return alert('Stop minutes-from-start must increase down the route.');
    const num = (v) => { const n = parseFloat(v); return isNaN(n) ? null : n; };
    const built = valid.map((s, i) => ({
      id: s.id ? s.id : `${routeId || 's'}_${Date.now()}_${i}`,
      name: s.name.trim(), lat: num(s.lat), lng: num(s.lng), offsetMinutes: offsets[i],
    }));
    const idByUid = {};
    valid.forEach((s, k) => { idByUid[s._uid] = built[k].id; });
    Object.entries(fares).forEach(([key, val]) => {
      const [fu, tu] = key.split('|');
      const fid = idByUid[fu], tid = idByUid[tu];
      const price = parseFloat(val);
      if (fid && tid && !isNaN(price)) {
        const row = built.find(b => b.id === fid);
        if (row) { row.faresTo = row.faresTo || {}; row.faresTo[tid] = price; }
      }
    });

    const mode = document.querySelector('input[name="drvMode"]:checked').value;
    let driverFields;
    if (mode === 'manual') {
      const mName = document.getElementById('mName').value.trim();
      const mPhone = document.getElementById('mPhone').value.trim();
      const mPlate = document.getElementById('mPlate').value.trim();
      const rows = parseRows(document.getElementById('mRows').value);
      if (mName.length < 3) return alert('Enter the driver name.');
      if (!/^\d{10}$/.test(mPhone)) return alert('Enter a 10-digit phone number.');
      if (!rows.length) return alert('Enter seats per row, e.g. 2,2,2,2,2,3.');
      const seats = rows.reduce((a, b) => a + b, 0);
      const vehicleDetails = composeVehicle({ type: document.getElementById('mType').value, brand: document.getElementById('mBrand').value.trim(), seats, plate: mPlate });
      driverFields = { driverId: '', driverName: mName, driverPhone: mPhone, vehicleDetails, plateNumber: mPlate.toUpperCase(), seatLayout: rows };
    } else {
      const d = driversData.find(x => x.id === drvSel.value);
      driverFields = {
        driverId: d ? d.id : '', driverName: d ? d.shuttleDriverName : '',
        driverPhone: d ? d.phoneNumber : '', vehicleDetails: d ? (d.vehicleDetails || '') : '',
        plateNumber: d ? (d.plateNumber || '') : '', seatLayout: d ? (d.seatLayout || []) : [],
      };
    }

    const payload = {
      id: routeId || '', name, description: document.getElementById('rd').value.trim(),
      fareInr: parseFloat(document.getElementById('rf').value) || 0,
      departureSlots: slotsArr.sort(), stops: built, ...driverFields,
    };
    document.getElementById('payload').value = JSON.stringify(payload);
    document.getElementById('submitForm').submit();
  };
})();
</script>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
