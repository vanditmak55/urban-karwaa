// ===========================================================================
// Urban Karwaa — views (part 2): driver console, admin console, profile, static
// ===========================================================================

const VEHICLE_TYPES = ['Sedan', 'SUV', 'Van', 'Tempo Traveller', 'Minibus', 'Bus'];
const parseRows = (s) => (s || '').split(',').map(x => parseInt(x.trim(), 10)).filter(n => n > 0);

function readFileBase64(file) {
  return new Promise((resolve, reject) => {
    const r = new FileReader();
    r.onload = () => resolve(String(r.result).split(',')[1]); // strip data: prefix
    r.onerror = reject;
    r.readAsDataURL(file);
  });
}

// ------------------------------------------------------------------ ADMIN
// Separate from the passenger login (js/views.js authModal) and the driver
// login below — Google sign-in only, gated by the admin_emails allowlist.
function renderAdminLogin(error) {
  UI.renderNav(null); UI.renderFooter(false);
  const root = UI.el(`<div class="page narrow"><div class="form-card center" style="max-width:380px;margin:48px auto;text-align:center">
    <h2 style="margin:0 0 4px">Admin Login</h2>
    <p class="muted" style="margin:0 0 18px">Sign in with an authorized Google account.</p>
    ${error ? `<p style="color:#c22;font-size:13px;margin:0 0 14px">${E(error)}</p>` : ''}
    <button class="btn block" id="adminGoogle">Continue with Google</button>
  </div></div>`);
  UI.mount(root);
  root.querySelector('#adminGoogle').onclick = async () => {
    // Redirect to '/' — the one URL guaranteed to be on Supabase's allowed
    // redirect list — and let app.js's bootstrap() route to /admin afterwards.
    localStorage.setItem('uk_login_role', 'admin');
    try { await API.adminAuth.signInGoogle(); } catch (e) { localStorage.removeItem('uk_login_role'); UI.toast(e.message || 'Google sign-in failed'); }
  };
}

Views.admin = async function () {
  // Admin has its own isolated session (js/config.js sbAdmin), completely
  // separate from the driver client and from the (dormant) passenger flow's
  // shared client — so this never reflects a driver/passenger sign-in.
  const session = await API.adminAuth.session();
  if (!session) { renderAdminLogin(); return; }
  API.setUserId(session.user.id);
  const email = (session.user.email || '').toLowerCase();
  let allowed;
  try {
    allowed = await API.admins.isAllowed(email);
  } catch (e) {
    // Surface the real DB error (e.g. RLS blocking the read) instead of a
    // generic "not authorized" that hides what's actually wrong.
    renderAdminLogin(`Could not check admin access: ${e.message || e}`);
    return;
  }
  if (!allowed) {
    await API.adminAuth.signOut();
    renderAdminLogin(`${email} isn't authorized for admin access.`);
    return;
  }
  state.adminSession = session;

  UI.renderNav(null); UI.renderFooter(false);
  const tabs = ['Routes', 'Trips', 'Passengers', 'Users', 'Drivers', 'Admins', 'Articles', 'Surveys'];
  const root = UI.el(`<div class="page wide">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:14px">
      <h1 class="page-title" style="margin:0">Admin console</h1>
      <button class="btn ghost sm" id="adminLogout">Logout</button>
    </div>
    <div class="tabs">${tabs.map((t, i) => `<button class="tab ${i === 0 ? 'active' : ''}" data-tab="${t}">${t}</button>`).join('')}</div>
    <div id="tabBody"></div></div>`);
  UI.mount(root);
  root.querySelector('#adminLogout').onclick = async () => { await API.adminAuth.signOut(); navigate('/admin'); };
  const body = root.querySelector('#tabBody');
  const select = (name) => {
    clearSubs();
    [...root.querySelectorAll('.tab')].forEach(b => b.classList.toggle('active', b.dataset.tab === name));
    ({ Routes: adminRoutes, Trips: adminTrips, Passengers: adminPassengers, Users: () => adminPeople('users'), Drivers: () => adminPeople('drivers'), Admins: adminAdmins, Articles: adminArticles, Surveys: adminSurveys }[name])(body);
  };
  root.querySelectorAll('.tab').forEach(b => b.onclick = () => select(b.dataset.tab));
  select('Routes');
};

function adminAdmins(body) {
  body.innerHTML = `
    <div class="form-card" style="margin-bottom:14px">
      <label class="field"><span>Name (optional)</span><input id="newAdminName" placeholder="Vandit"/></label>
      <label class="field"><span>Grant admin access</span><input id="newAdminEmail" placeholder="name@example.com"/></label>
      <button class="btn" id="addAdmin">+ Add admin</button>
    </div>
    <div id="list"><div class="spinner"></div></div>`;
  const load = async () => {
    const list = body.querySelector('#list');
    if (!list) return;
    const rows = await API.admins.all();
    list.innerHTML = rows.length ? '' : `<p class="muted">No admins yet.</p>`;
    rows.forEach(a => {
      const item = UI.el(`<div class="list-item"><div style="flex:1"><b>${E(a.name || a.emails)}</b>
        ${a.name ? `<div class="muted">${E(a.emails)}</div>` : ''}</div>
        <button class="btn sm danger" data-r>Remove</button></div>`);
      item.querySelector('[data-r]').onclick = async () => {
        if ((a.emails || '').toLowerCase() === (state.adminSession?.user?.email || '').toLowerCase()) return UI.toast("You can't remove your own access.");
        if (confirm(`Remove admin access for ${a.emails}?`)) { await API.admins.remove(a.id); load(); }
      };
      list.appendChild(item);
    });
  };
  body.querySelector('#addAdmin').onclick = async () => {
    const inp = body.querySelector('#newAdminEmail');
    const nameInp = body.querySelector('#newAdminName');
    const email = inp.value.trim();
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) return UI.toast('Enter a valid email.');
    try { await API.admins.add(email, nameInp.value.trim()); inp.value = ''; nameInp.value = ''; UI.toast('Admin added'); load(); }
    catch (e) { UI.toast(e.message || 'Could not add admin'); }
  };
  load();
}

function adminRoutes(body) {
  body.innerHTML = `<button class="btn" id="add">+ Add route</button><div id="list" style="margin-top:14px"></div>`;
  body.querySelector('#add').onclick = () => adminRouteForm(body, null);
  trackSub(API.routes.watch(routes => {
    const list = body.querySelector('#list'); if (!list) return;
    list.innerHTML = routes.length ? '' : `<p class="muted">No routes yet.</p>`;
    routes.forEach(r => {
      const item = UI.el(`<div class="list-item"><div style="flex:1"><b>${E(r.name)}</b>
        <div class="muted">${(r.stops || []).length} stops · ₹${Number(r.fareInr || 0).toFixed(0)} · ${(r.departureSlots || []).join(', ')}</div></div>
        <button class="btn sm ghost" data-e>Edit</button><button class="btn sm danger" data-d>Delete</button></div>`);
      item.querySelector('[data-e]').onclick = () => adminRouteForm(body, r);
      item.querySelector('[data-d]').onclick = async () => { if (confirm(`Delete "${r.name}"?`)) await API.routes.remove(r.id); };
      list.appendChild(item);
    });
  }));
}

async function adminRouteForm(body, route) {
  const isEdit = !!route;
  let _uid = 0;
  const mkUid = () => `u${_uid++}`;
  let stops = (route?.stops || []).map(s => ({ ...s, _uid: mkUid() }));
  if (!stops.length) stops = [{ id: '', name: '', lat: '', lng: '', offsetMinutes: 0, _uid: mkUid() }, { id: '', name: '', lat: '', lng: '', offsetMinutes: 0, _uid: mkUid() }];
  // Per-segment prices keyed by "fromUid|toUid" (mapped to stop ids on save).
  const fares = {};
  {
    const src = route?.stops || [];
    for (let i = 0; i < src.length; i++)
      for (let j = i + 1; j < src.length; j++) {
        const v = src[i] && src[i].faresTo ? src[i].faresTo[src[j].id] : undefined;
        if (v != null) fares[`${stops[i]._uid}|${stops[j]._uid}`] = String(v);
      }
  }
  let slots = [...(route?.departureSlots || [])];
  body.innerHTML = `<div class="form-card"><div class="spinner"></div></div>`;
  const drivers = (await API.drivers.all()).filter(d => d.shuttleDriverName);
  const form = UI.el(`<div class="form-card">
    <h3 style="margin:0 0 12px">${isEdit ? 'Edit route' : 'Add route'}</h3>
    <label class="field"><span>Route name</span><input id="rn" value="${E(route?.name || '')}"/></label>
    <label class="field"><span>Description</span><input id="rd" value="${E(route?.description || '')}"/></label>
    <label class="field"><span>Fare (₹) — optional</span><input id="rf" type="number" value="${route?.fareInr ?? ''}"/></label>
    <label class="field"><span>Departure times (comma separated, e.g. 08:00,09:30)</span><input id="rsl" value="${E(slots.join(','))}"/></label>
    <div style="font-weight:700;margin:10px 0 6px">Stops (name · optional lat/lng · minutes-from-start)</div><div id="stops"></div>
    <button class="btn ghost sm" id="addStop">+ Add stop</button>
    <div id="routePreviewWrap" style="margin-top:12px">
      <div style="font-size:11px;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--ink-soft);margin-bottom:6px">Route preview</div>
      <div id="adminRouteMap" style="width:100%;height:300px;border-radius:12px;overflow:hidden;border:1.5px solid var(--hairline);background:var(--ivory)"></div>
      <div id="adminRouteMapStatus" class="muted" style="font-size:12px;margin-top:6px;text-align:center">Choose stops from search to draw the route.</div>
    </div>
    <div style="font-weight:700;margin:16px 0 4px">Segment prices (pickup → drop, ₹) — optional</div>
    <div class="muted" style="font-size:12px;margin-bottom:8px">Set a price per pickup→drop pair. Leave blank to use the base fare above.</div>
    <div id="fares"></div>
    <hr style="margin:16px 0;border:none;border-top:1px solid var(--hairline)"/>
    <div style="font-weight:700;margin:0 0 8px">Assign driver &amp; vehicle</div>
    <div style="display:flex;gap:18px;margin-bottom:12px;flex-wrap:wrap">
      <label style="display:flex;align-items:center;gap:6px;font-size:13.5px"><input type="radio" name="drvMode" value="existing" style="width:auto"/> Select registered driver</label>
      <label style="display:flex;align-items:center;gap:6px;font-size:13.5px"><input type="radio" name="drvMode" value="manual" style="width:auto"/> Add driver details</label>
    </div>
    <div id="modeExisting">
      <label class="field"><span>Driver</span><select id="drv">
        <option value="">— Unassigned —</option>
        ${drivers.map(d => `<option value="${E(d.id)}" ${route?.driverId === d.id ? 'selected' : ''}>${E(d.shuttleDriverName)}${d.vehicleDetails ? ' · ' + E(d.vehicleDetails) : ''}</option>`).join('')}
      </select></label>
      <div id="drvInfo" class="muted" style="font-size:12.5px;margin-bottom:6px"></div>
      ${drivers.length ? '' : '<div class="muted" style="font-size:12.5px">No registered drivers yet. Switch to “Add driver details” to enter them manually.</div>'}
    </div>
    <div id="modeManual" style="display:none">
      <label class="field"><span>Driver name</span><input id="mName" value="${E((!route?.driverId && route?.driverName) || '')}"/></label>
      <label class="field"><span>Phone number</span><input id="mPhone" value="${E((!route?.driverId && route?.driverPhone) || '')}"/></label>
      <label class="field"><span>Vehicle type</span><select id="mType">${VEHICLE_TYPES.map(t => `<option ${t === 'Minibus' ? 'selected' : ''}>${t}</option>`).join('')}</select></label>
      <label class="field"><span>Brand (optional)</span><input id="mBrand" placeholder="e.g. Force Traveller"/></label>
      <label class="field"><span>Plate number</span><input id="mPlate" placeholder="GJ01AB1234" value="${E((!route?.driverId && route?.plateNumber) || '')}"/></label>
      <label class="field"><span>Seats per row (comma separated)</span><input id="mRows" value="${E((!route?.driverId && route?.seatLayout?.length) ? route.seatLayout.join(',') : '2,2,2,2,2,3')}"/></label>
      <div id="mSeatInfo" class="muted" style="font-size:12.5px"></div>
    </div>
    <div style="display:flex;gap:10px;margin-top:10px"><button class="btn" id="save">Save</button><button class="btn ghost" id="cancel">Cancel</button></div>
  </div>`);
  body.innerHTML = ''; body.appendChild(form);

  const drvSel = form.querySelector('#drv');
  const drvInfo = form.querySelector('#drvInfo');
  const showDrv = () => {
    const d = drivers.find(x => x.id === drvSel.value);
    drvInfo.innerHTML = d
      ? `Phone: ${E(d.phoneNumber || '—')} · Vehicle: ${E(d.vehicleDetails || '—')} · ${(d.seatLayout || []).reduce((a, b) => a + b, 0)} seats`
      : 'Unassigned — this route will not appear for any driver until you assign one.';
  };
  drvSel.onchange = showDrv; showDrv();

  // Driver mode: pick a registered driver, or enter details manually.
  const modeExisting = form.querySelector('#modeExisting');
  const modeManual = form.querySelector('#modeManual');
  const radios = [...form.querySelectorAll('input[name="drvMode"]')];
  const setMode = (m) => {
    modeExisting.style.display = m === 'existing' ? '' : 'none';
    modeManual.style.display = m === 'manual' ? '' : 'none';
  };
  radios.forEach(r => r.onchange = () => setMode(r.value));
  // Default to manual when editing a route that has manual driver details.
  const initMode = (isEdit && !route.driverId && (route.driverName || (route.seatLayout || []).length))
    ? 'manual' : 'existing';
  (radios.find(r => r.value === initMode) || radios[0]).checked = true;
  setMode(initMode);

  const mRows = form.querySelector('#mRows');
  const mSeatInfo = form.querySelector('#mSeatInfo');
  const showSeats = () => {
    const rows = parseRows(mRows.value);
    const total = rows.reduce((a, b) => a + b, 0);
    mSeatInfo.textContent = rows.length ? `${total} seats · ${rows.length} rows` : 'Enter seats per row, e.g. 2,2,2,2,2,3';
  };
  mRows.oninput = showSeats; showSeats();
  UI.bindPhone(form.querySelector('#mPhone'));

  const stopsBox = form.querySelector('#stops');
  const faresBox = form.querySelector('#fares');
  const routeMapEl = form.querySelector('#adminRouteMap');
  const routeMapStatus = form.querySelector('#adminRouteMapStatus');
  let routeMap = null;
  let routeDirectionsRenderer = null;
  let routeLine = null;
  let routeMarkers = [];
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
      if (routeMapStatus) routeMapStatus.textContent = 'Choose stops from search to draw the route.';
      if (routeMap) clearRoutePreview();
      return;
    }
    if (window._mapsFailed) {
      if (routeMapStatus) routeMapStatus.textContent = 'Google Maps is blocked by the API key setup. Check billing, enabled APIs, and localhost referrer access.';
      return;
    }
    if (!window.google || !window.google.maps) {
      if (!routePreviewWaitingForMaps && window.onMapsReady) {
        routePreviewWaitingForMaps = true;
        window.onMapsReady(() => { routePreviewWaitingForMaps = false; updateRoutePreview(); });
      }
      return;
    }
    if (!routeMap) {
      routeMap = new google.maps.Map(routeMapEl, {
        center: { lat: coords[0].lat, lng: coords[0].lng },
        zoom: 12,
        mapTypeControl: false,
        streetViewControl: false,
        fullscreenControl: true,
      });
      routeDirectionsRenderer = new google.maps.DirectionsRenderer({
        map: routeMap,
        suppressMarkers: true,
        polylineOptions: { strokeColor: '#E2543A', strokeOpacity: 0.85, strokeWeight: 5 },
      });
    }

    clearRoutePreview();
    const bounds = new google.maps.LatLngBounds();
    coords.forEach((s, i) => {
      const pos = { lat: s.lat, lng: s.lng };
      bounds.extend(pos);
      routeMarkers.push(new google.maps.Marker({
        position: pos,
        map: routeMap,
        title: s.name,
        label: { text: String(i + 1), color: '#fff', fontSize: '11px', fontWeight: '800' },
        icon: {
          path: google.maps.SymbolPath.CIRCLE,
          scale: i === 0 || i === coords.length - 1 ? 10 : 8,
          fillColor: i === 0 ? '#2F3537' : i === coords.length - 1 ? '#E2543A' : '#8A8580',
          fillOpacity: 1,
          strokeColor: '#fff',
          strokeWeight: 2,
        },
      }));
    });
    routeMap.fitBounds(bounds);
    if (coords.length === 1) {
      routeMap.setZoom(14);
      if (routeMapStatus) routeMapStatus.textContent = 'Add one more mapped stop to draw the driving route.';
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
        if (routeMapStatus) routeMapStatus.textContent = `${coords.length} mapped stops · driving route ready.`;
      } else {
        routeLine = new google.maps.Polyline({
          path: coords.map(s => ({ lat: s.lat, lng: s.lng })),
          strokeColor: '#E2543A',
          strokeOpacity: 0.65,
          strokeWeight: 4,
          map: routeMap,
        });
        if (routeMapStatus) routeMapStatus.textContent = `${coords.length} mapped stops · showing direct preview.`;
      }
    });
  };
  if (window.onMapsError) window.onMapsError(updateRoutePreview);

  const drawFares = () => {
    let html = '';
    for (let i = 0; i < stops.length; i++)
      for (let j = i + 1; j < stops.length; j++) {
        const a = stops[i], b = stops[j];
        if (!(a.name || '').trim() || !(b.name || '').trim()) continue;
        const key = `${a._uid}|${b._uid}`;
        html += `<div style="display:flex;gap:8px;align-items:center;margin-bottom:6px">
          <span style="flex:1;font-size:13px">${E(a.name)} → ${E(b.name)}</span>
          <input type="number" min="0" placeholder="₹" value="${E(fares[key] ?? '')}" data-fk="${E(key)}" style="width:120px"/></div>`;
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
      const row = UI.el(`<div style="display:flex;gap:6px;margin-bottom:8px;align-items:center;flex-wrap:wrap">
        <span class="muted" style="min-width:16px">${i + 1}</span>
        <input placeholder="Stop name (type to search)" value="${E(s.name || '')}" data-f="name" style="flex:2;min-width:180px"/>
        <input placeholder="Lat" value="${s.lat ?? ''}" data-f="lat" style="flex:1;min-width:90px"/>
        <input placeholder="Lng" value="${s.lng ?? ''}" data-f="lng" style="flex:1;min-width:90px"/>
        <input placeholder="ETA min" value="${s.offsetMinutes ?? 0}" data-f="offsetMinutes" style="width:80px"/>
        <button class="btn sm danger" data-del>✕</button></div>`);

      // Wire lat/lng/offsetMinutes oninput
      row.querySelectorAll('input[data-f]').forEach(inp => {
        if (inp.dataset.f === 'name') return; // handled by autocomplete below
        inp.oninput = () => { s[inp.dataset.f] = inp.value; updateRoutePreview(); };
      });

      // Places autocomplete on the name input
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
          drawFares();
          updateRoutePreview();
        });
      };
      if (window.onMapsReady) window.onMapsReady(attachAutocomplete);
      else attachAutocomplete();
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
  form.querySelector('#addStop').onclick = () => { stops.push({ id: '', name: '', lat: '', lng: '', offsetMinutes: 0, _uid: mkUid() }); drawStops(); updateRoutePreview(); };
  form.querySelector('#cancel').onclick = () => adminRoutes(body);
  form.querySelector('#save').onclick = async () => {
    const name = form.querySelector('#rn').value.trim();
    const slotsArr = form.querySelector('#rsl').value.split(',').map(x => x.trim()).filter(Boolean);
    const valid = stops.filter(s => (s.name || '').trim());
    if (!name) return UI.toast('Route name required.');
    if (!slotsArr.length) return UI.toast('Add at least one departure time.');
    if (!slotsArr.every(s => /^\d{1,2}:\d{2}$/.test(s))) return UI.toast('Times must be HH:mm (e.g. 08:30).');
    if (valid.length < 2) return UI.toast('Add at least two stops.');
    // Lat/Lng and fare are optional — admins may leave them blank.
    // Stop minutes must be increasing along the route (logical schedule).
    const offsets = valid.map(s => parseInt(s.offsetMinutes, 10) || 0);
    for (let i = 1; i < offsets.length; i++) if (offsets[i] < offsets[i - 1]) return UI.toast('Stop minutes-from-start must increase down the route.');
    const num = (v) => { const n = parseFloat(v); return isNaN(n) ? null : n; };
    const built = valid.map((s, i) => ({
      id: s.id ? s.id : `${route?.id || 's'}_${Date.now()}_${i}`,
      name: s.name.trim(), lat: num(s.lat), lng: num(s.lng), offsetMinutes: offsets[i],
    }));
    // Attach per-segment prices: map fromUid|toUid -> pickup stop's faresTo[dropId].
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
    // Build driver/vehicle fields from the active mode.
    const mode = form.querySelector('input[name="drvMode"]:checked').value;
    let driverFields;
    if (mode === 'manual') {
      const mName = form.querySelector('#mName').value.trim();
      const mPhone = form.querySelector('#mPhone').value.trim();
      const mPlate = form.querySelector('#mPlate').value.trim();
      const rows = parseRows(form.querySelector('#mRows').value);
      if (mName.length < 3) return UI.toast('Enter the driver name.');
      if (!UI.isPhone(mPhone)) { form.querySelector('#mPhone')._validatePhone(); return UI.toast('Please enter 10 digits'); }
      if (!rows.length) return UI.toast('Enter seats per row, e.g. 2,2,2,2,2,3.');
      const seats = rows.reduce((a, b) => a + b, 0);
      const vehicleDetails = API.drivers.composeVehicle({
        type: form.querySelector('#mType').value,
        brand: form.querySelector('#mBrand').value.trim(),
        seats, plate: mPlate,
      });
      driverFields = {
        driverId: '', driverName: mName, driverPhone: mPhone,
        vehicleDetails, plateNumber: mPlate.toUpperCase(), seatLayout: rows,
      };
    } else {
      const d = drivers.find(x => x.id === drvSel.value);
      driverFields = {
        driverId: d ? d.id : '', driverName: d ? d.shuttleDriverName : '',
        driverPhone: d ? d.phoneNumber : '', vehicleDetails: d ? (d.vehicleDetails || '') : '',
        plateNumber: d ? (d.plateNumber || '') : '', seatLayout: d ? (d.seatLayout || []) : [],
      };
    }
    try {
      await API.routes.upsert({
        id: route?.id || '', name, description: form.querySelector('#rd').value.trim(),
        fareInr: parseFloat(form.querySelector('#rf').value) || 0,
        departureSlots: slotsArr.sort(), stops: built,
        ...driverFields,
      });
      UI.toast('Route saved'); adminRoutes(body);
    } catch (e) { UI.toast(e.message || 'Save failed'); }
  };
}

function adminTrips(body) {
  body.innerHTML = `<div id="list"><div class="spinner"></div></div>`;
  trackSub(API.trips.watchAll(trips => {
    const list = body.querySelector('#list'); if (!list) return;
    list.innerHTML = trips.length ? '' : `<p class="muted">No trips.</p>`;
    trips.forEach(t => list.appendChild(UI.el(`<div class="list-item"><div style="flex:1">
      <b>${E(t.driverName || 'Unassigned')}</b> <span class="muted">${E(t.vehicleDetails || '')}</span>
      <div class="muted">${E(t.departureSlot)} · ${(t.seatLayout || []).reduce((a, b) => a + b, 0)} seats</div></div>
      <span class="badge ${t.status === 'enroute' ? 'blue' : t.status === 'completed' ? 'green' : 'orange'}">${E(t.status)}</span></div>`)));
  }));
}

async function adminPassengers(body) {
  body.innerHTML = `<div id="list"><div class="spinner"></div></div>`;
  const list = body.querySelector('#list');
  const bookings = await API.bookings.all();
  const fmtDate = (ms) => ms ? new Date(ms).toLocaleString([], { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—';
  list.innerHTML = bookings.length ? '' : `<p class="muted">No bookings.</p>`;
  bookings.forEach(b => list.appendChild(UI.el(`<div class="list-item"><div style="flex:1">
    <b>${E(b.userName || '')}</b> ${b.seatId ? `<span class="pill">Seat ${E(UI.seatLabelFromId(b.seatId))}</span>` : ''}
    <div class="muted">${E(b.userPhone || '')} · ${E(fmtDate(b.createdAt))} · ${E(b.departureSlot)}</div></div>
    <span class="badge ${b.status === 'cancelled' ? 'red' : 'blue'}">${E(b.status)}</span></div>`)));
}

async function adminPeople(table) {
  const body = document.getElementById('tabBody');
  const isDrivers = table === 'drivers';
  body.innerHTML = `${isDrivers ? `<button class="btn" id="addDriver">+ Add driver</button>` : ''}
    <div id="list" style="margin-top:${isDrivers ? '14px' : '0'}"><div class="spinner"></div></div>`;
  if (isDrivers) body.querySelector('#addDriver').onclick = () => adminDriverForm(body, null);
  const list = body.querySelector('#list');
  const rows = table === 'users' ? await API.users.all() : await API.drivers.all();
  list.innerHTML = rows.length ? '' : `<p class="muted">None.</p>`;
  rows.forEach(u => {
    const name = u.name || u.shuttleDriverName || '(no name)';
    const blocked = u.blockStatus === 'yes';
    const item = UI.el(`<div class="list-item"><div style="flex:1"><b>${E(name)}</b>
      <div class="muted">${E(u.email || u.phoneNumber || '')}</div></div>
      <span class="badge ${blocked ? 'red' : 'green'}">${blocked ? 'Blocked' : 'Active'}</span>
      ${isDrivers ? `<button class="btn sm ghost" data-e>Edit</button>` : ''}
      <button class="btn sm ${blocked ? '' : 'danger'}" data-b>${blocked ? 'Unblock' : 'Block'}</button></div>`);
    if (isDrivers) item.querySelector('[data-e]').onclick = () => adminDriverForm(body, u);
    item.querySelector('[data-b]').onclick = async () => { await API.setBlock(table, u.id, !blocked); adminPeople(table); };
    list.appendChild(item);
  });
}

// Admin-side add/edit driver — driver is matched to their account by email,
// so admin can fully set them up (including assigned vehicle/seat layout)
// before the driver has ever signed in. On first Google sign-in with that
// email, Views.driver claims this row instead of showing a blank form.
function adminDriverForm(body, driver) {
  const isEdit = !!driver;
  const layout = Array.isArray(driver?.seatLayout) && driver.seatLayout.length
    ? driver.seatLayout.join(',') : '2,2,2,2,2,3';
  body.innerHTML = `<div class="form-card">
    <h3 style="margin:0 0 12px">${isEdit ? 'Edit driver' : 'Add driver'}</h3>
    <label class="field"><span>Email *</span><input id="adEmail" type="email" placeholder="driver@example.com" value="${E(driver?.email || '')}" ${isEdit ? 'disabled' : ''}/></label>
    <label class="field"><span>Driver name</span><input id="adName" value="${E(driver?.shuttleDriverName || '')}"/></label>
    <label class="field"><span>Phone number</span><input id="adPhone" value="${E(driver?.phoneNumber || '')}"/></label>
    <label class="field"><span>Vehicle type</span><select id="adType">${VEHICLE_TYPES.map(t => `<option ${t === (driver?.vehicleType || 'Minibus') ? 'selected' : ''}>${t}</option>`).join('')}</select></label>
    <label class="field"><span>Brand (optional)</span><input id="adBrand" placeholder="e.g. Force Traveller" value="${E(driver?.vehicleBrand || '')}"/></label>
    <label class="field"><span>Plate number</span><input id="adPlate" placeholder="GJ01AB1234" value="${E(driver?.plateNumber || '')}"/></label>
    <label class="field"><span>Seats per row</span><input id="adRows" value="${E(layout)}"/></label>
    <div id="adSeatInfo" class="muted" style="font-size:12.5px;margin-bottom:10px"></div>
    <div style="display:flex;gap:10px"><button class="btn" id="save">Save</button><button class="btn ghost" id="cancel">Cancel</button></div>
  </div>`;
  const rowsInp = body.querySelector('#adRows');
  const phoneInp = body.querySelector('#adPhone');
  const seatInfo = body.querySelector('#adSeatInfo');
  const showSeats = () => {
    const rows = parseRows(rowsInp.value);
    const total = rows.reduce((a, b) => a + b, 0);
    seatInfo.textContent = rows.length ? `${total} seats · ${rows.length} rows` : 'Enter seats per row, e.g. 2,2,2,2,2,3';
  };
  rowsInp.oninput = showSeats; showSeats();
  UI.bindPhone(phoneInp);
  body.querySelector('#cancel').onclick = () => adminPeople('drivers');
  body.querySelector('#save').onclick = async () => {
    const email = body.querySelector('#adEmail').value.trim();
    const name = body.querySelector('#adName').value.trim();
    const phone = phoneInp.value.trim();
    const seatLayout = parseRows(rowsInp.value);
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) return UI.toast('Enter a valid email.');
    if (name.length < 3) return UI.toast('Enter the driver name.');
    if (!UI.isPhone(phone)) { phoneInp._validatePhone(); return UI.toast('Please enter 10 digits'); }
    if (!body.querySelector('#adPlate').value.trim()) return UI.toast('Enter the plate number.');
    if (!seatLayout.length) return UI.toast('Enter seats per row, e.g. 2,2,2,2,2,3.');
    try {
      await API.drivers.adminSave({
        id: driver?.id, email, name, phone,
        vehicleType: body.querySelector('#adType').value,
        vehicleBrand: body.querySelector('#adBrand').value.trim(),
        plateNumber: body.querySelector('#adPlate').value.trim(),
        seatLayout,
      });
      UI.toast(isEdit ? 'Driver updated' : 'Driver added — they can now sign in with that email.');
      adminPeople('drivers');
    } catch (e) { UI.toast(e.message || 'Could not save driver'); }
  };
}

function adminRequests(body) {
  body.innerHTML = `<div id="list"><div class="spinner"></div></div>`;
  trackSub(API.requests.watchAll(reqs => {
    const list = body.querySelector('#list'); if (!list) return;
    list.innerHTML = reqs.length ? '' : `<p class="muted">No requests.</p>`;
    reqs.forEach(r => {
      const item = UI.el(`<div class="list-item"><div style="flex:1"><b>${E(r.routeName)}</b>
        <div class="muted">${E(r.fromStop)} → ${E(r.toStop)} · ${E(r.proposedSlot)} · ${E(r.driverName || '')}</div></div>
        <span class="badge ${r.status === 'approved' ? 'green' : r.status === 'rejected' ? 'red' : 'orange'}">${E(r.status)}</span>
        <button class="btn sm" data-a>Approve</button><button class="btn sm danger" data-r>Reject</button></div>`);
      item.querySelector('[data-a]').onclick = () => API.requests.setStatus(r.id, 'approved');
      item.querySelector('[data-r]').onclick = () => API.requests.setStatus(r.id, 'rejected');
      list.appendChild(item);
    });
  }));
}

// ------------------------------------------------------------- MY BOOKINGS
Views.myBookings = async function () {
  const ok = await ensureAuth();
  if (!ok) { navigate('/'); return; }
  UI.renderNav(state.profile); UI.renderFooter(true);
  UI.loading();
  const [mine, routes] = await Promise.all([API.bookings.mine(), API.routes.all()]);
  const routeById = {};
  routes.forEach(r => { routeById[r.id] = r; });
  const stopName = (r, id) => r?.stops?.find(s => s.id === id)?.name || '—';
  const fmt = (ms) => ms ? new Date(ms).toLocaleDateString([], { day: '2-digit', month: 'short', year: 'numeric' }) : '—';
  const root = UI.el(`<div class="page narrow"><h1 class="page-title">My bookings</h1><div id="list"></div></div>`);
  UI.mount(root);
  const list = root.querySelector('#list');
  if (!mine.length) {
    list.innerHTML = `<div class="form-card"><p class="muted" style="margin:0">You have no bookings yet. <a onclick="navigate('/')" style="color:var(--terracotta);font-weight:600;cursor:pointer">Book a seat</a>.</p></div>`;
    return;
  }
  mine.forEach(b => {
    const r = routeById[b.routeId];
    const fare = r ? API.segmentFare(r, b.boardingStopId, b.dropStopId) : 0;
    const seat = b.seatId ? UI.seatLabelFromId(b.seatId) : '—';
    const cancelled = b.status === 'cancelled';
    const card = UI.el(`<div class="card" style="margin-bottom:12px;cursor:pointer">
      <div class="card-pad">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px">
          <div style="font-weight:700">${E(stopName(r, b.boardingStopId))} → ${E(stopName(r, b.dropStopId))}</div>
          <span class="badge ${cancelled ? 'red' : 'blue'}">${E(b.status)}</span>
        </div>
        <div class="muted" style="font-size:12.5px;margin:6px 0">${E(r?.name || '')} · ${E(fmt(b.createdAt))} · ${E(b.departureSlot)}</div>
        <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid var(--hairline);padding-top:10px">
          <span class="pill">Seat ${E(seat)}</span>
          <span class="price">₹${fare.toFixed(0)}</span>
        </div>
      </div></div>`);
    card.onclick = () => navigate('/booked?booking=' + encodeURIComponent(b.bookingId));
    list.appendChild(card);
  });
};

// ------------------------------------------------------------------ PROFILE
Views.profile = async function () {
  const ok = await ensureAuth();
  if (!ok) { navigate('/'); return; }
  UI.renderNav(state.profile); UI.renderFooter(true);
  const p = state.profile;
  const root = UI.el(`<div class="page narrow">
    <div class="card" style="margin-bottom:16px"><div style="background:var(--graphite);padding:28px;text-align:center;color:#fff">
      <div id="av"></div>
      <label class="btn white sm" style="margin-top:12px;display:inline-block">Change photo<input id="photo" type="file" accept="image/*" class="hidden"/></label>
      <h2 style="margin:12px 0 2px">${E(p.name || 'Guest')}</h2>
      <div style="opacity:.9">${E(p.email || '')}</div>
    </div></div>
    <div class="form-card">
      <h3 style="margin:0 0 12px">Edit details</h3>
      <label class="field"><span>Full name</span><input id="n" value="${E(p.name || '')}"/></label>
      <label class="field"><span>Phone</span><input id="ph" value="${E(p.phone || '')}"/></label>
      <label class="field"><span>Email (cannot change)</span><input value="${E(p.email || '')}" disabled/></label>
      <button class="btn block" id="save">Save changes</button>
      <button class="btn ghost block" id="logout" style="margin-top:10px">Logout</button>
    </div></div>`);
  UI.mount(root);
  const drawAv = () => { root.querySelector('#av').innerHTML = UI.avatarHTML(state.profile.photoUrl, state.profile.name, { size: 96, cls: 'avatar-lg', fbCls: 'avatar-fallback-lg' }); };
  drawAv();
  root.querySelector('#photo').onchange = async (e) => {
    const f = e.target.files[0]; if (!f) return;
    if (!f.type.startsWith('image/')) return UI.toast('Please choose an image file.');
    try {
      const b64 = await readFileBase64(f);
      await API.users.setPhoto(API.userId(), b64);
      state.profile.photoUrl = b64; drawAv(); UI.renderNav(state.profile); UI.toast('Photo updated');
    } catch (err) { UI.toast(err.message || 'Upload failed'); }
  };
  root.querySelector('#logout').onclick = () => appLogout();
  UI.bindPhone(root.querySelector('#ph'));
  root.querySelector('#save').onclick = async () => {
    const name = root.querySelector('#n').value.trim();
    const phone = root.querySelector('#ph').value.trim();
    if (name.length < 3) return UI.toast('Enter a valid name.');
    if (!UI.isPhone(phone)) { root.querySelector('#ph')._validatePhone(); return UI.toast('Please enter 10 digits'); }
    try {
      await API.users.save({ id: API.userId(), name, phone, email: p.email, photoUrl: state.profile.photoUrl || '' });
      state.profile.name = name; state.profile.phone = phone;
      UI.renderNav(state.profile); UI.toast('Profile updated');
    } catch (e) { UI.toast(e.message || 'Save failed'); }
  };
};

// ------------------------------------------------------------------ DRIVER DASHBOARD
// Separate from the passenger login (js/views.js authModal) and the admin
// login above — Google sign-in only, no email/password, no name+phone step.
function renderDriverLogin() {
  UI.renderNav(null); UI.renderFooter(false);
  const root = UI.el(`<div class="page narrow"><div class="form-card center" style="max-width:380px;margin:48px auto;text-align:center">
    <h2 style="margin:0 0 4px">Driver Login</h2>
    <p class="muted" style="margin:0 0 18px">Sign in with Google to access your driver dashboard.</p>
    <button class="btn block" id="driverGoogle">Continue with Google</button>
  </div></div>`);
  UI.mount(root);
  root.querySelector('#driverGoogle').onclick = async () => {
    // Redirect to '/' — the one URL guaranteed to be on Supabase's allowed
    // redirect list — and let app.js's bootstrap() route to /driver afterwards.
    localStorage.setItem('uk_login_role', 'driver');
    try { await API.driverAuth.signInGoogle(); } catch (e) { localStorage.removeItem('uk_login_role'); UI.toast(e.message || 'Google sign-in failed'); }
  };
}

Views.driver = async function () {
  // Driver has its own isolated session (js/config.js sbDriver), completely
  // separate from the admin client and from the (dormant) passenger flow's
  // shared client — so this never reflects an admin/passenger sign-in.
  const session = await API.driverAuth.session();
  if (!session) { renderDriverLogin(); return; }
  API.setUserId(session.user.id);
  UI.renderNav(null); UI.renderFooter(false);
  UI.loading();

  const userId = session.user.id;
  const email = session.user.email || '';
  // Claiming: if admin already pre-created a driver row for this email
  // (before this person ever signed in), it gets re-keyed to their real
  // auth id here, so all their admin-assigned details show up immediately.
  const [allRoutes, driverRecord] = await Promise.all([API.routes.all(), API.drivers.claim(userId, email)]);
  const isRegisteredDriver = !!(driverRecord && driverRecord.shuttleDriverName && driverRecord.phoneNumber);

  // Match by driverId, or by phone (for manually-assigned drivers on a route).
  const myRoutes = allRoutes.filter(r =>
    (r.driverId && r.driverId === userId) ||
    (r.driverPhone && driverRecord && r.driverPhone === driverRecord.phoneNumber)
  );

  const root = UI.el(`<div class="page wide">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:6px">
      <div>
        <h1 class="page-title" style="margin:0">Driver Dashboard</h1>
        <div class="muted" style="font-size:13px">Welcome back, ${E(driverRecord?.shuttleDriverName || email || 'Driver')}</div>
      </div>
      <button class="btn ghost sm" id="driverLogout">Logout</button>
    </div>
    <div id="driverBody"></div>
  </div>`);
  UI.mount(root);
  root.querySelector('#driverLogout').onclick = async () => { await API.driverAuth.signOut(); navigate('/driver'); };
  const body = root.querySelector('#driverBody');

  // No saved details yet — show the setup form. Once submitted, the form
  // disappears for good and every future visit shows the details card below.
  if (!isRegisteredDriver) {
    body.appendChild(driverSetupCard(driverRecord, email));
    return;
  }

  body.appendChild(driverDetailsCard(driverRecord, email));

  if (!myRoutes.length) {
    body.insertAdjacentHTML('beforeend', `
      <div class="form-card" style="text-align:center;padding:32px;margin-top:14px">
        <div style="font-size:40px;margin-bottom:12px">🚌</div>
        <h3 style="margin:0 0 8px">No routes assigned</h3>
        <p class="muted">Admin can now assign you while creating a route.</p>
      </div>`);
    return;
  }

  // Render each assigned route as a card
  for (const route of myRoutes) {
    const card = UI.el(`<div class="card" style="margin-bottom:20px;overflow:visible">
      <div style="background:var(--graphite);color:#fff;padding:16px 20px;border-radius:16px 16px 0 0">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
          <div>
            <div style="font-size:17px;font-weight:800">${E(route.name)}</div>
            <div style="opacity:.75;font-size:12px;margin-top:2px">${E(route.vehicleDetails || 'Vehicle TBD')} · ${(route.seatLayout || []).reduce((a,b)=>a+b,0) || '—'} seats</div>
          </div>
          <div style="text-align:right">
            <div style="font-size:12px;opacity:.75">Stops</div>
            <div style="font-weight:700">${(route.stops || []).length}</div>
          </div>
        </div>
      </div>
      <div class="card-pad">
        <!-- Stop sequence -->
        <div style="margin-bottom:14px">
          <div style="font-size:11px;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--ink-soft);margin-bottom:8px">Route Stops</div>
          <div style="display:flex;flex-wrap:wrap;align-items:center;gap:4px">
            ${(route.stops || []).map((s, i) => `
              <span style="display:inline-flex;align-items:center;gap:4px">
                <span style="background:var(--warm-grey);border-radius:6px;padding:4px 10px;font-size:12px;font-weight:600">${E(s.name)}</span>
                ${i < route.stops.length - 1 ? `<span style="color:var(--terracotta);font-weight:700">→</span>` : ''}
              </span>`).join('')}
          </div>
        </div>
        <!-- Departure slots with trip panels -->
        <div style="font-size:11px;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--ink-soft);margin-bottom:8px">Today's Trips</div>
        <div id="slots-${E(route.id)}"></div>
      </div>
    </div>`);
    body.appendChild(card);
    renderDriverSlots(route, card.querySelector(`#slots-${route.id}`));
  }
};

// Read-only summary shown once a driver's details exist — replaces the setup
// form entirely (per-request: "once driver enters their details the form
// should just disappear"). "Edit" swaps this card for the editable form.
function driverDetailsCard(driverRecord, email) {
  const seats = (driverRecord.seatLayout || []).reduce((a, b) => a + b, 0);
  const card = UI.el(`<div class="form-card" style="margin-bottom:16px">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:10px">
      <h3 style="margin:0">Driver profile</h3>
      <button class="btn ghost sm" id="editDriver">Edit</button>
    </div>
    <div style="font-size:13.5px;line-height:2">
      <div><b>${E(driverRecord.shuttleDriverName)}</b></div>
      <div class="muted">${E(driverRecord.phoneNumber)}</div>
      <div class="muted">${E(email)}</div>
      <div class="muted">${E(driverRecord.vehicleDetails || 'Vehicle not set')}</div>
      <div class="muted">${seats} seats · plate ${E(driverRecord.plateNumber || '—')}</div>
    </div>
  </div>`);
  card.querySelector('#editDriver').onclick = () => card.replaceWith(driverSetupCard(driverRecord, email));
  return card;
}

function driverSetupCard(driverRecord, email) {
  const layout = Array.isArray(driverRecord?.seatLayout) && driverRecord.seatLayout.length
    ? driverRecord.seatLayout.join(',') : '2,2,2,2,2,3';
  const card = UI.el(`<div class="form-card" style="margin-bottom:16px">
    <h3 style="margin:0 0 12px">${driverRecord ? 'Edit driver profile' : 'Complete your driver profile'}</h3>
    <label class="field"><span>Driver name</span><input id="dName" value="${E(driverRecord?.shuttleDriverName || '')}"/></label>
    <label class="field"><span>Phone number</span><input id="dPhone" value="${E(driverRecord?.phoneNumber || '')}"/></label>
    <label class="field"><span>Vehicle type</span><select id="dType">${VEHICLE_TYPES.map(t => `<option ${t === (driverRecord?.vehicleType || 'Minibus') ? 'selected' : ''}>${t}</option>`).join('')}</select></label>
    <label class="field"><span>Brand (optional)</span><input id="dBrand" placeholder="e.g. Force Traveller" value="${E(driverRecord?.vehicleBrand || '')}"/></label>
    <label class="field"><span>Plate number</span><input id="dPlate" placeholder="GJ01AB1234" value="${E(driverRecord?.plateNumber || '')}"/></label>
    <label class="field"><span>Seats per row</span><input id="dRows" value="${E(layout)}"/></label>
    <div id="dSeatInfo" class="muted" style="font-size:12.5px;margin-bottom:10px"></div>
    <button class="btn" id="saveDriverProfile">${driverRecord ? 'Save changes' : 'Save driver profile'}</button>
  </div>`);
  const rowsInp = card.querySelector('#dRows');
  const phoneInp = card.querySelector('#dPhone');
  const seatInfo = card.querySelector('#dSeatInfo');
  const showSeats = () => {
    const rows = parseRows(rowsInp.value);
    const total = rows.reduce((a, b) => a + b, 0);
    seatInfo.textContent = rows.length ? `${total} seats · ${rows.length} rows` : 'Enter seats per row, e.g. 2,2,2,2,2,3';
  };
  rowsInp.oninput = showSeats; showSeats();
  UI.bindPhone(phoneInp);
  card.querySelector('#saveDriverProfile').onclick = async () => {
    const name = card.querySelector('#dName').value.trim();
    const phone = phoneInp.value.trim();
    const seatLayout = parseRows(rowsInp.value);
    if (name.length < 3) return UI.toast('Enter the driver name.');
    if (!UI.isPhone(phone)) { phoneInp._validatePhone(); return UI.toast('Please enter 10 digits'); }
    if (!card.querySelector('#dPlate').value.trim()) return UI.toast('Enter the plate number.');
    if (!seatLayout.length) return UI.toast('Enter seats per row, e.g. 2,2,2,2,2,3.');
    try {
      await API.drivers.save({
        id: driverRecord?.id,
        email,
        name,
        phone,
        vehicleType: card.querySelector('#dType').value,
        vehicleBrand: card.querySelector('#dBrand').value.trim(),
        plateNumber: card.querySelector('#dPlate').value.trim(),
        seatLayout,
      });
      UI.toast('Driver profile saved.');
      Views.driver();
    } catch (e) { UI.toast(e.message || 'Could not save driver profile'); }
  };
  return card;
}

async function renderDriverSlots(route, container) {
  const slots = route.departureSlots || [];
  if (!slots.length) {
    container.innerHTML = `<p class="muted">No departure times set.</p>`;
    return;
  }

  for (const slot of slots) {
    const slotDiv = UI.el(`<div style="border:1.5px solid var(--hairline);border-radius:12px;margin-bottom:12px;overflow:hidden">
      <div style="background:var(--ivory);padding:12px 16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
        <div style="font-size:15px;font-weight:800;color:var(--graphite)">🕐 ${E(slot)}</div>
        <div id="trip-status-${E(route.id)}-${E(slot)}" style="font-size:12px"></div>
      </div>
      <div id="trip-panel-${E(route.id)}-${E(slot)}" style="padding:14px 16px"></div>
    </div>`);
    container.appendChild(slotDiv);
    loadDriverTripPanel(route, slot,
      slotDiv.querySelector(`#trip-panel-${route.id}-${slot}`),
      slotDiv.querySelector(`#trip-status-${route.id}-${slot}`)
    );
  }
}

async function loadDriverTripPanel(route, slot, panel, statusEl) {
  panel.innerHTML = `<div class="spinner" style="margin:8px auto"></div>`;
  try {
    const trip = await API.trips.findOrCreateTrip(route, slot);
    renderTripPanel(route, slot, trip, panel, statusEl);
    // Live-refresh every 5s
    const interval = setInterval(async () => {
      if (!document.body.contains(panel)) { clearInterval(interval); return; }
      try {
        const updated = await API.trips.get(trip.tripId);
        if (updated) renderTripPanel(route, slot, updated, panel, statusEl);
      } catch (_) {}
    }, 5000);
  } catch (e) {
    panel.innerHTML = `<p class="muted">Could not load trip: ${E(e.message || e)}</p>`;
  }
}

function renderTripPanel(route, slot, trip, panel, statusEl) {
  const isEnroute = trip.status === 'enroute';
  const isCompleted = trip.status === 'completed';

  // Status badge
  statusEl.innerHTML = `<span class="badge ${isEnroute ? 'blue' : isCompleted ? 'green' : 'orange'}">
    ${isEnroute ? '🟢 En Route' : isCompleted ? '✅ Completed' : '🟡 Scheduled'}
  </span>`;

  // Fetch manifest
  API.bookings.forTrip(trip.tripId).then(manifest => {
    const stopName = (id) => (route.stops || []).find(s => s.id === id)?.name || '—';
    const progress = API.tripProgress(trip, route);
    const nextStop = progress ? (route.stops || [])[progress.nextIndex] : null;
    const manifestHtml = manifest.length
      ? `<table style="width:100%;border-collapse:collapse;font-size:13px;margin-top:10px">
          <thead><tr style="background:var(--warm-grey)">
            <th style="padding:8px 10px;text-align:left;font-weight:700">Passenger</th>
            <th style="padding:8px 10px;text-align:left;font-weight:700">Phone</th>
            <th style="padding:8px 10px;text-align:left;font-weight:700">Boards at</th>
            <th style="padding:8px 10px;text-align:left;font-weight:700">Drops at</th>
            <th style="padding:8px 10px;text-align:left;font-weight:700">Seat</th>
            <th style="padding:8px 10px;text-align:left;font-weight:700">Fare</th>
          </tr></thead>
          <tbody>
            ${manifest.map((b, i) => `<tr style="border-top:1px solid var(--hairline);background:${i%2?'var(--ivory)':'#fff'}">
              <td style="padding:8px 10px;font-weight:600">${E(b.userName || '—')}</td>
              <td style="padding:8px 10px">${E(b.userPhone || '—')}</td>
              <td style="padding:8px 10px">${E(stopName(b.boardingStopId))}</td>
              <td style="padding:8px 10px">${E(stopName(b.dropStopId))}</td>
              <td style="padding:8px 10px"><span class="pill">Seat ${E(UI.seatLabelFromId(b.seatId))}</span></td>
              <td style="padding:8px 10px;font-weight:700;color:var(--terracotta)">₹${API.segmentFare(route, b.boardingStopId, b.dropStopId).toFixed(0)}</td>
            </tr>`).join('')}
          </tbody>
        </table>
        <div style="margin-top:10px;font-size:13px;color:var(--ink-soft)">
          <b>${manifest.length}</b> passenger${manifest.length !== 1 ? 's' : ''} · Total fare: <b style="color:var(--terracotta)">₹${manifest.reduce((sum, b) => sum + API.segmentFare(route, b.boardingStopId, b.dropStopId), 0).toFixed(0)}</b>
        </div>`
      : `<p class="muted" style="margin:8px 0">No bookings for this slot yet.</p>`;

    // Action buttons
    let actionHtml = '';
    if (!isCompleted) {
      if (!isEnroute) {
        actionHtml = `<button class="btn" id="startTrip-${E(trip.tripId)}" style="margin-top:12px">▶ Start Trip</button>`;
      } else {
        actionHtml = `
          <div style="display:flex;gap:10px;margin-top:12px;flex-wrap:wrap">
            <button class="btn ghost" id="broadcastGps-${E(trip.tripId)}">📍 Broadcast Location</button>
            ${nextStop && progress.nextIndex > progress.reachedIndex ? `<button class="btn ghost" id="advanceStop-${E(trip.tripId)}">Reached ${E(nextStop.name)}</button>` : ''}
            <button class="btn danger" id="completeTrip-${E(trip.tripId)}">✅ Complete Trip</button>
          </div>
          ${nextStop ? `<div class="muted" style="font-size:12px;margin-top:6px">Next stop: <b>${E(nextStop.name)}</b></div>` : ''}
          <div id="gps-status-${E(trip.tripId)}" class="muted" style="font-size:12px;margin-top:6px"></div>`;
      }
    }

    panel.innerHTML = manifestHtml + actionHtml;

    // Wire Start Trip
    const startBtn = panel.querySelector(`#startTrip-${trip.tripId}`);
    if (startBtn) startBtn.onclick = async () => {
      startBtn.disabled = true; startBtn.textContent = 'Starting…';
      try {
        await API.trips.startForRoute({
          route, slot,
          driverId: API.userId(),
          driverName: route.driverName || '',
          driverPhone: route.driverPhone || '',
          vehicleDetails: route.vehicleDetails || '',
          seatLayout: route.seatLayout || [],
        });
        UI.toast('Trip started!');
        loadDriverTripPanel(route, slot, panel, statusEl);
      } catch (e) { UI.toast(e.message || 'Failed to start trip'); startBtn.disabled = false; startBtn.textContent = '▶ Start Trip'; }
    };

    // Wire Complete Trip
    const completeBtn = panel.querySelector(`#completeTrip-${trip.tripId}`);
    if (completeBtn) completeBtn.onclick = async () => {
      if (!confirm('Mark this trip as completed?')) return;
      completeBtn.disabled = true;
      try {
        await API.trips.complete(trip.tripId);
        UI.toast('Trip completed!');
        loadDriverTripPanel(route, slot, panel, statusEl);
      } catch (e) { UI.toast(e.message || 'Failed'); completeBtn.disabled = false; }
    };

    const advanceBtn = panel.querySelector(`#advanceStop-${trip.tripId}`);
    if (advanceBtn && nextStop && progress) advanceBtn.onclick = async () => {
      advanceBtn.disabled = true;
      try {
        await API.trips.advance(trip.tripId, progress.nextIndex);
        UI.toast(`${nextStop.name} marked reached`);
        loadDriverTripPanel(route, slot, panel, statusEl);
      } catch (e) { UI.toast(e.message || 'Could not update stop'); advanceBtn.disabled = false; }
    };

    // Wire GPS Broadcast — with Roads API snapping
    let _geoWatchId = null;
    const gpsBtn = panel.querySelector(`#broadcastGps-${trip.tripId}`);
    const gpsStatus = panel.querySelector(`#gps-status-${trip.tripId}`);

    // Snap a lat/lng to the nearest road via Roads API, fallback to raw coords
    const snapToRoad = async (lat, lng) => {
      try {
        const res = await fetch(
          `https://roads.googleapis.com/v1/nearestRoads?points=${lat},${lng}&key=${window.MAPS_API_KEY}`
        );
        const data = await res.json();
        if (data.snappedPoints && data.snappedPoints.length) {
          const loc = data.snappedPoints[0].location;
          return { lat: loc.latitude, lng: loc.longitude };
        }
      } catch (_) {}
      return { lat, lng };
    };

    if (gpsBtn) gpsBtn.onclick = () => {
      if (_geoWatchId !== null) {
        navigator.geolocation.clearWatch(_geoWatchId);
        _geoWatchId = null;
        gpsBtn.classList.remove('danger');
        gpsBtn.textContent = '📍 Broadcast Location';
        gpsStatus.textContent = 'GPS broadcast stopped.';
        return;
      }
      if (!navigator.geolocation) { UI.toast('Geolocation not supported.'); return; }
      gpsBtn.textContent = '🔴 Stop Broadcasting';
      gpsBtn.classList.add('danger');
      gpsStatus.textContent = 'Acquiring GPS…';
      _geoWatchId = navigator.geolocation.watchPosition(
        async (pos) => {
          const { latitude: rawLat, longitude: rawLng, accuracy } = pos.coords;
          // Snap to road before saving
          const { lat, lng } = await snapToRoad(rawLat, rawLng);
          await API.trips.updateLocation(trip.tripId, lat, lng);
          gpsStatus.textContent = `📍 Broadcasting — ${lat.toFixed(5)}, ${lng.toFixed(5)} (±${Math.round(accuracy)}m, road-snapped)`;
          // Update driver map marker if visible
          if (window._driverMapMarkers && window._driverMapMarkers[trip.tripId]) {
            window._driverMapMarkers[trip.tripId].setPosition({ lat, lng });
          }
        },
        (err) => { gpsStatus.textContent = `GPS error: ${err.message}`; },
        { enableHighAccuracy: true, maximumAge: 5000, timeout: 10000 }
      );
    };

    // Driver route map — show after manifest when trip is en route
    if (isEnroute) {
      const mapStops = (route.stops || []).filter(s => s.lat != null && s.lng != null);
      if (mapStops.length >= 2) {
        window.onMapsReady(() => {
        const mapId = `driverMap-${trip.tripId}`;
        const mapWrap = document.createElement('div');
        mapWrap.style.cssText = 'margin-top:14px';
        mapWrap.innerHTML = `
          <div style="font-size:11px;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--ink-soft);margin-bottom:6px">Route Map</div>
          <div id="${mapId}" style="width:100%;height:260px;border-radius:12px;overflow:hidden;border:1.5px solid var(--hairline)"></div>
          <div id="${mapId}-eta" class="muted" style="font-size:12px;margin-top:6px;text-align:center"></div>`;
        panel.appendChild(mapWrap);

        const driverMap = new google.maps.Map(document.getElementById(mapId), {
          center: { lat: mapStops[0].lat, lng: mapStops[0].lng },
          zoom: 12,
          mapTypeControl: false,
          streetViewControl: false,
        });

        // Directions API road polyline
        const directionsService = new google.maps.DirectionsService();
        const directionsRenderer = new google.maps.DirectionsRenderer({
          map: driverMap,
          suppressMarkers: true,
          polylineOptions: { strokeColor: '#E2543A', strokeOpacity: 0.8, strokeWeight: 5 },
        });
        directionsService.route({
          origin: { lat: mapStops[0].lat, lng: mapStops[0].lng },
          destination: { lat: mapStops[mapStops.length - 1].lat, lng: mapStops[mapStops.length - 1].lng },
          waypoints: mapStops.slice(1, -1).map(s => ({ location: { lat: s.lat, lng: s.lng }, stopover: true })),
          travelMode: google.maps.TravelMode.DRIVING,
          optimizeWaypoints: false,
        }, (result, status) => {
          if (status === 'OK') directionsRenderer.setDirections(result);
          else new google.maps.Polyline({ path: mapStops.map(s => ({ lat: s.lat, lng: s.lng })), strokeColor: '#E2543A', strokeOpacity: 0.7, strokeWeight: 4, map: driverMap });
        });

        // Stop markers with progress indication
        const progress = API.tripProgress(trip, route);
        const reachedIdx = progress ? progress.reachedIndex : 0;
        mapStops.forEach((s, i) => {
          const reached = i <= reachedIdx;
          const isNext = i === reachedIdx + 1;
          new google.maps.Marker({
            position: { lat: s.lat, lng: s.lng },
            map: driverMap,
            title: s.name,
            icon: {
              path: google.maps.SymbolPath.CIRCLE,
              scale: isNext ? 10 : 7,
              fillColor: reached ? '#C9C6C1' : isNext ? '#E2543A' : '#2F3537',
              fillOpacity: 1,
              strokeColor: '#fff',
              strokeWeight: 2,
            },
            label: reached ? { text: '✓', color: '#fff', fontSize: '9px', fontWeight: 'bold' } : null,
            zIndex: isNext ? 10 : 1,
          });
        });

        // Shuttle position marker
        if (!window._driverMapMarkers) window._driverMapMarkers = {};
        const shuttlePos = (trip.currentLat != null && trip.currentLng != null)
          ? { lat: trip.currentLat, lng: trip.currentLng }
          : (progress && progress.pos && progress.pos.lat != null ? progress.pos : null);
        if (shuttlePos) {
          window._driverMapMarkers[trip.tripId] = new google.maps.Marker({
            position: shuttlePos,
            map: driverMap,
            title: 'Your location',
            icon: {
              url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(
                `<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 36 36">
                  <circle cx="18" cy="18" r="18" fill="#E2543A"/>
                  <text x="18" y="24" text-anchor="middle" font-size="18">🚌</text>
                </svg>`),
              scaledSize: new google.maps.Size(36, 36),
              anchor: new google.maps.Point(18, 18),
            },
            zIndex: 20,
          });
          driverMap.setCenter(shuttlePos);
        }

        // Distance Matrix: ETA to next stop
        const nextStop = mapStops[reachedIdx + 1];
        if (nextStop && shuttlePos) {
          const dmService = new google.maps.DistanceMatrixService();
          dmService.getDistanceMatrix({
            origins: [shuttlePos],
            destinations: [{ lat: nextStop.lat, lng: nextStop.lng }],
            travelMode: google.maps.TravelMode.DRIVING,
            drivingOptions: { departureTime: new Date(), trafficModel: 'bestguess' },
          }, (response, status) => {
            const etaEl = document.getElementById(`${mapId}-eta`);
            if (!etaEl) return;
            if (status === 'OK') {
              const element = response.rows[0]?.elements[0];
              if (element && element.status === 'OK') {
                const mins = Math.ceil((element.duration_in_traffic || element.duration).value / 60);
                etaEl.textContent = `Next stop: ${nextStop.name} — ~${mins} min away`;
              }
            }
          });
        }
        }); // onMapsReady
      }
    }
  });
}

// ------------------------------------------------------------------ STATIC
Views.staticPage = function (title, html) {
  UI.renderNav(state.profile); UI.renderFooter(true);
  UI.mount(UI.el(`<div class="page"><h1 class="page-title">${E(title)}</h1><div class="form-card">${html}</div></div>`));
};
