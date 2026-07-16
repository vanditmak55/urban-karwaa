// ===========================================================================
// Urban Karwaa — data layer (vanilla JS over supabase-js).
// Mirrors the Flutter services: same tables, columns, enums and behaviour.
// ===========================================================================

const API = (() => {
  const uuid = () =>
    (crypto.randomUUID ? crypto.randomUUID()
      : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
          const r = (Math.random() * 16) | 0;
          return (c === 'x' ? r : (r & 0x3) | 0x8).toString(16);
        }));

  const now = () => Date.now();

  // Epoch ms for local midnight today. Seat availability resets each new day:
  // only bookings created today count against a route+slot's seats.
  function startOfToday() { const d = new Date(); d.setHours(0, 0, 0, 0); return d.getTime(); }

  // Fallback "dummy" vehicle used when a route has no real vehicle assigned yet,
  // so every route + time slot is always bookable. 13-seater (5×2 + rear 3).
  const DUMMY_SEAT_LAYOUT = [2, 2, 2, 2, 2, 3];
  const DUMMY_VEHICLE = 'Urban Karwaa Shuttle · 13-seater';

  // ---- current user id (auth user) ----
  let _userId = null;
  function setUserId(id) { _userId = id; }
  function userId() { return _userId; }

  // ---- realtime helper: initial fetch + re-fetch on changes + polling fallback ----
  function watch(channelName, table, filter, fetchFn, cb) {
    let stopped = false;
    const run = () => { if (!stopped) fetchFn().then(cb).catch(() => {}); };
    run();
    const sub = { event: '*', schema: 'public', table };
    if (filter) sub.filter = filter;
    const ch = sb
      .channel(channelName + '-' + Math.random().toString(36).slice(2))
      .on('postgres_changes', sub, run)
      .subscribe();
    // Poll every 4s so live updates work even if a realtime event is missed.
    const timer = setInterval(run, 4000);
    return {
      ch, timer,
      stop() { stopped = true; clearInterval(timer); try { sb.removeChannel(ch); } catch (_) {} },
    };
  }
  function unwatch(h) {
    if (!h) return;
    if (typeof h.stop === 'function') h.stop();
    else { try { sb.removeChannel(h); } catch (_) {} }
  }

  // =========================== AUTH ===========================
  const auth = {
    async signIn(email, password) {
      const { data, error } = await sb.auth.signInWithPassword({ email: email.trim(), password });
      if (error) throw error;
      return data.session;
    },
    async signUp(email, password) {
      const { data, error } = await sb.auth.signUp({ email: email.trim(), password });
      if (error) throw error;
      if (!data.session) {
        // Auto-confirm trigger means we can usually sign in right away.
        try { await sb.auth.signInWithPassword({ email: email.trim(), password }); } catch (_) {}
      }
      return (await sb.auth.getSession()).data.session;
    },
    async signInGoogle(path = '/') {
      const { error } = await sb.auth.signInWithOAuth({
        provider: 'google',
        options: { redirectTo: window.location.origin + path },
      });
      if (error) throw error;
    },
    async signOut() { await sb.auth.signOut(); },
    async session() {
      try { return (await sb.auth.getSession()).data.session; }
      catch (_) { return null; }
    },
    onChange(cb) { return sb.auth.onAuthStateChange((e, s) => cb(e, s)); },
  };

  // Admin/driver sign-in runs entirely on the role's own isolated client
  // (see config.js) — it both starts the Google OAuth redirect and detects
  // the resulting session, so the session is written straight to that
  // client's own storage key and never touches `sb`'s, which is what keeps
  // it from leaking into the passenger context or the other role, even in
  // another tab.
  function makeRoleAuth(client) {
    return {
      async signInGoogle(path = '/') {
        const { error } = await client.auth.signInWithOAuth({
          provider: 'google',
          options: { redirectTo: window.location.origin + path },
        });
        if (error) throw error;
      },
      async session() {
        try { return (await client.auth.getSession()).data.session; }
        catch (_) { return null; }
      },
      async signOut() { await client.auth.signOut(); },
      onChange(cb) { return client.auth.onAuthStateChange((e, s) => cb(e, s)); },
    };
  }
  const adminAuth = makeRoleAuth(sbAdmin);
  const driverAuth = makeRoleAuth(sbDriver);

  // =========================== USERS / PROFILE ===========================
  const users = {
    async load(id = _userId) {
      if (!id) return null;
      const { data } = await sb.from('users').select('*').eq('id', id).maybeSingle();
      return data;
    },
    async save({ id, name, email, phone, photoUrl }) {
      const row = { id, name, email, phone, blockStatus: 'no' };
      if (photoUrl !== undefined) row.photoUrl = photoUrl;
      const { error } = await sb.from('users').upsert(row);
      if (error) throw error;
    },
    async setPhoto(id, base64) {
      const { error } = await sb.from('users').update({ photoUrl: base64 }).eq('id', id);
      if (error) throw error;
    },
    async isBlocked(id = _userId) {
      if (!id) return false;
      const { data } = await sb.from('users').select('blockStatus').eq('id', id).maybeSingle();
      return data && data.blockStatus === 'yes';
    },
    async fieldsFilled(id = _userId) {
      if (!id) return false;
      const { data } = await sb.from('users').select('name,email,phone').eq('id', id).maybeSingle();
      if (!data) return false;
      return !!(data.name && data.email && data.phone);
    },
    async all() {
      const { data } = await sb.from('users').select('*').order('name');
      return data || [];
    },
  };

  // =========================== ADMIN ALLOWLIST ===========================
  // Backed by the pre-existing `admin` table (columns: id, created_at, name,
  // emails) rather than a new one — an email is allowed if a row's `emails`
  // matches it.
  const admins = {
    async isAllowed(email) {
      if (!email) return false;
      const { data, error } = await sb.from('admin').select('id').ilike('emails', email.trim()).maybeSingle();
      if (error) throw error;
      return !!data;
    },
    async all() {
      const { data } = await sb.from('admin').select('*').order('name');
      return data || [];
    },
    async add(email, name) {
      const clean = (email || '').trim().toLowerCase();
      if (!clean) throw new Error('Email is required');
      const { error } = await sb.from('admin').insert({ emails: clean, name: name || '' });
      if (error) throw error;
    },
    async remove(id) {
      const { error } = await sb.from('admin').delete().eq('id', id);
      if (error) throw error;
    },
  };

  // =========================== ROUTES ===========================
  const routes = {
    async all() {
      const { data } = await sb.from('shuttleRoutes').select('*').order('name');
      return data || [];
    },
    async forDriver(driverId) {
      if (!driverId) return [];
      const { data } = await sb.from('shuttleRoutes').select('*').eq('driverId', driverId).order('name');
      return data || [];
    },
    async get(id) {
      const { data } = await sb.from('shuttleRoutes').select('*').eq('id', id).maybeSingle();
      return data;
    },
    watch(cb) {
      return watch('routes', 'shuttleRoutes', null, () => routes.all(), cb);
    },
    async upsert(route) {
      const id = route.id && route.id.length ? route.id : uuid();
      const row = { ...route, id };
      const { error } = await sb.from('shuttleRoutes').upsert(row);
      if (error) throw error;
      return id;
    },
    async remove(id) {
      const { error } = await sb.from('shuttleRoutes').delete().eq('id', id);
      if (error) throw error;
    },
  };

  // =========================== TRIPS ===========================
  const trips = {
    async findActive(routeId, slot) {
      const { data } = await sb.from('shuttleTrips').select('*')
        .eq('routeId', routeId).eq('departureSlot', slot);
      return (data || []).find(t => t.status === 'scheduled' || t.status === 'enroute') || null;
    },
    async createScheduled({ routeId, departureSlot, driverName, driverPhone, vehicleDetails, seatLayout }) {
      const tripId = uuid();
      const { error } = await sb.from('shuttleTrips').insert({
        tripId, routeId, departureSlot,
        driverId: '', driverName, driverPhone, vehicleDetails,
        status: 'scheduled', currentStopIndex: 0, seatLayout,
      });
      if (error) throw error;
      await sb.from('shuttleBookings').update({ tripId })
        .eq('routeId', routeId).eq('departureSlot', departureSlot)
        .eq('tripId', '').eq('status', 'booked');
      return tripId;
    },
    async start({ routeId, departureSlot, driverId, driverName, driverPhone, vehicleDetails, seatLayout }) {
      const tripId = uuid();
      const { error } = await sb.from('shuttleTrips').insert({
        tripId, routeId, departureSlot,
        driverId, driverName, driverPhone, vehicleDetails,
        status: 'enroute', currentStopIndex: 0, seatLayout, startedAt: now(),
      });
      if (error) throw error;
      await sb.from('shuttleBookings').update({ tripId })
        .eq('routeId', routeId).eq('departureSlot', departureSlot)
        .eq('tripId', '').eq('status', 'booked');
      return tripId;
    },
    async get(tripId) {
      const { data } = await sb.from('shuttleTrips').select('*').eq('tripId', tripId).maybeSingle();
      return data;
    },
    // Returns the active trip for a route+slot, creating a *scheduled* one from
    // the route's assigned vehicle if needed. Returns null if the route has no
    // assigned vehicle (so the slot is not bookable).
    async findOrCreateTrip(route, slot) {
      const existing = await trips.findActive(route.id, slot);
      if (existing) {
        // Always expose a seat layout so the slot is bookable even if no real
        // vehicle is assigned to the trip yet (dummy fallback).
        if (!(existing.seatLayout || []).length) existing.seatLayout = DUMMY_SEAT_LAYOUT.slice();
        return existing;
      }
      const layout = (Array.isArray(route.seatLayout) && route.seatLayout.length)
        ? route.seatLayout : DUMMY_SEAT_LAYOUT.slice();
      const tripId = uuid();
      const { error } = await sb.from('shuttleTrips').insert({
        tripId, routeId: route.id, departureSlot: slot,
        driverId: route.driverId || '', driverName: route.driverName || '',
        driverPhone: route.driverPhone || '', vehicleDetails: route.vehicleDetails || DUMMY_VEHICLE,
        status: 'scheduled', currentStopIndex: 0, seatLayout: layout, startedAt: null,
      });
      if (error) throw error;
      await sb.from('shuttleBookings').update({ tripId })
        .eq('routeId', route.id).eq('departureSlot', slot)
        .eq('tripId', '').eq('status', 'booked');
      return trips.get(tripId);
    },
    // Driver goes on duty for a route+slot: reuse the scheduled trip if one
    // exists (set it enroute + start time), otherwise create one enroute.
    async startForRoute({ route, slot, driverId, driverName, driverPhone, vehicleDetails, seatLayout }) {
      const existing = await trips.findActive(route.id, slot);
      if (existing) {
        await sb.from('shuttleTrips').update({
          status: 'enroute', startedAt: existing.startedAt || now(),
          driverId, driverName, driverPhone, vehicleDetails,
          seatLayout: (existing.seatLayout && existing.seatLayout.length) ? existing.seatLayout : seatLayout,
        }).eq('tripId', existing.tripId);
        await sb.from('shuttleBookings').update({ tripId: existing.tripId })
          .eq('routeId', route.id).eq('departureSlot', slot)
          .eq('tripId', '').eq('status', 'booked');
        return existing.tripId;
      }
      return trips.start({ routeId: route.id, departureSlot: slot, driverId, driverName, driverPhone, vehicleDetails, seatLayout });
    },
    watch(tripId, cb) {
      return watch('trip', 'shuttleTrips', `tripId=eq.${tripId}`, () => trips.get(tripId), cb);
    },
    async updateLocation(tripId, lat, lng) {
      await sb.from('shuttleTrips').update({ currentLat: lat, currentLng: lng }).eq('tripId', tripId);
    },
    async advance(tripId, stopIndex) {
      await sb.from('shuttleTrips').update({ currentStopIndex: stopIndex }).eq('tripId', tripId);
    },
    async complete(tripId) {
      await sb.from('shuttleTrips').update({ status: 'completed' }).eq('tripId', tripId);
    },
    async all() {
      const { data } = await sb.from('shuttleTrips').select('*');
      return data || [];
    },
    watchAll(cb) { return watch('trips', 'shuttleTrips', null, () => trips.all(), cb); },
  };

  // =========================== BOOKINGS ===========================
  const bookings = {
    async create({ route, departureSlot, boardingStopId, dropStopId, userName, userPhone, seatId, activeTrip }) {
      const trip = activeTrip || (await trips.findActive(route.id, departureSlot));
      const booking = {
        bookingId: uuid(),
        tripId: trip ? trip.tripId : '',
        routeId: route.id,
        departureSlot,
        userId: _userId,
        userName, userPhone,
        boardingStopId, dropStopId,
        status: 'booked',
        createdAt: now(),
        seatId: seatId || '',
      };
      const { error } = await sb.from('shuttleBookings').insert(booking);
      if (error) throw error;
      return booking;
    },
    async takenSeatIds(tripId) {
      if (!tripId) return new Set();
      const { data } = await sb.from('shuttleBookings').select('seatId,status,createdAt').eq('tripId', tripId);
      // Only today's bookings hold a seat — a new day frees every seat again.
      const from = startOfToday();
      return new Set((data || [])
        .filter(r => r.status !== 'cancelled' && r.seatId && (r.createdAt || 0) >= from)
        .map(r => r.seatId));
    },
    watchTaken(tripId, cb) {
      if (!tripId) { cb(new Set()); return null; }
      return watch('seats', 'shuttleBookings', `tripId=eq.${tripId}`,
        () => bookings.takenSeatIds(tripId), cb);
    },
    async get(bookingId) {
      const { data } = await sb.from('shuttleBookings').select('*').eq('bookingId', bookingId).maybeSingle();
      return data;
    },
    watchOne(bookingId, cb) {
      return watch('booking', 'shuttleBookings', `bookingId=eq.${bookingId}`, () => bookings.get(bookingId), cb);
    },
    async cancel(bookingId) {
      await sb.from('shuttleBookings').update({ status: 'cancelled' }).eq('bookingId', bookingId);
    },
    async mine() {
      const { data } = await sb.from('shuttleBookings').select('*')
        .eq('userId', _userId).order('createdAt', { ascending: false });
      return data || [];
    },
    async forTrip(tripId) {
      const { data } = await sb.from('shuttleBookings').select('*').eq('tripId', tripId);
      return (data || []).filter(b => b.status !== 'cancelled')
        .sort((a, b) => a.createdAt - b.createdAt);
    },
    watchManifest(tripId, cb) {
      return watch('manifest', 'shuttleBookings', `tripId=eq.${tripId}`, () => bookings.forTrip(tripId), cb);
    },
    async setStatus(bookingId, status) {
      await sb.from('shuttleBookings').update({ status }).eq('bookingId', bookingId);
    },
    async all() {
      const { data } = await sb.from('shuttleBookings').select('*').order('createdAt', { ascending: false });
      return data || [];
    },
  };

  // =========================== DRIVERS ===========================
  const drivers = {
    composeVehicle({ type, brand, seats, plate }) {
      const parts = [];
      if (type) parts.push(type);
      if (brand) parts.push(brand);
      if (seats > 0) parts.push(`${seats}-seater`);
      if (plate) parts.push(plate.toUpperCase());
      return parts.join(' · ');
    },
    async load(id = _userId) {
      if (!id) return null;
      const { data } = await sb.from('drivers').select('*').eq('id', id).maybeSingle();
      if (!data) return null;
      const layout = Array.isArray(data.seatLayout) ? data.seatLayout : [];
      if (!data.shuttleDriverName || !data.phoneNumber || !data.vehicleType ||
          !data.plateNumber || layout.length === 0) return null;
      return data;
    },
    async get(id = _userId) {
      if (!id) return null;
      const { data } = await sb.from('drivers').select('*').eq('id', id).maybeSingle();
      return data;
    },
    async getByEmail(email) {
      if (!email) return null;
      const { data } = await sb.from('drivers').select('*').eq('email', email.trim().toLowerCase()).maybeSingle();
      return data;
    },
    // Resolves the driver row for a freshly-signed-in user: their own row by
    // id if it already exists, otherwise an admin-pre-created row matching
    // their email — which is "claimed" by re-keying it to their real auth id
    // so all future lookups by id work normally. Returns null for a brand
    // new driver who has never been added by admin or saved their own profile.
    async claim(id, email) {
      if (!id) return null;
      const own = await drivers.get(id);
      if (own) return own;
      const byEmail = await drivers.getByEmail(email);
      if (!byEmail) return null;
      const { data, error } = await sb.from('drivers').update({ id }).eq('id', byEmail.id).select().maybeSingle();
      if (error) throw error;
      return data || byEmail;
    },
    async save({ id = _userId, email, name, phone, vehicleType, vehicleBrand, seatLayout, plateNumber, photoUrl }) {
      if (!id) return;
      const seats = seatLayout.reduce((a, b) => a + b, 0);
      const { data: existing } = await sb.from('drivers').select('blockStatus').eq('id', id).maybeSingle();
      const row = {
        id,
        shuttleDriverName: name,
        phoneNumber: phone,
        vehicleType,
        vehicleBrand,
        vehicleSeats: seats,
        plateNumber: (plateNumber || '').toUpperCase(),
        seatLayout,
        vehicleDetails: drivers.composeVehicle({ type: vehicleType, brand: vehicleBrand, seats, plate: plateNumber }),
        blockStatus: existing ? existing.blockStatus : 'no',
      };
      if (email !== undefined) row.email = (email || '').trim().toLowerCase() || null;
      if (photoUrl !== undefined) row.photoUrl = photoUrl;
      const { error } = await sb.from('drivers').upsert(row);
      if (error) throw error;
    },
    // Admin-side create/edit — keyed by email so a driver can be pre-registered
    // before they've ever signed in. If a row already exists for that email
    // (either admin-created earlier, or the driver's own saved profile), it's
    // updated in place rather than duplicated.
    async adminSave({ id, email, name, phone, vehicleType, vehicleBrand, seatLayout, plateNumber }) {
      const cleanEmail = (email || '').trim().toLowerCase();
      if (!cleanEmail) throw new Error('Email is required');
      let rowId = id;
      if (!rowId) {
        const existingByEmail = await drivers.getByEmail(cleanEmail);
        rowId = existingByEmail ? existingByEmail.id : uuid();
      }
      const seats = (seatLayout || []).reduce((a, b) => a + b, 0);
      const { data: existing } = await sb.from('drivers').select('blockStatus').eq('id', rowId).maybeSingle();
      const row = {
        id: rowId,
        email: cleanEmail,
        shuttleDriverName: name,
        phoneNumber: phone,
        vehicleType,
        vehicleBrand,
        vehicleSeats: seats,
        plateNumber: (plateNumber || '').toUpperCase(),
        seatLayout,
        vehicleDetails: drivers.composeVehicle({ type: vehicleType, brand: vehicleBrand, seats, plate: plateNumber }),
        blockStatus: existing ? existing.blockStatus : 'no',
      };
      const { error } = await sb.from('drivers').upsert(row);
      if (error) throw error;
      return rowId;
    },
    async all() {
      const { data } = await sb.from('drivers').select('*');
      return data || [];
    },
  };

  // =========================== MODERATION ===========================
  async function setBlock(table, id, blocked) {
    await sb.from(table).update({ blockStatus: blocked ? 'yes' : 'no' }).eq('id', id);
  }

  // =========================== ROUTE REQUESTS ===========================
  const requests = {
    async submit({ driverName, driverPhone, routeName, fromStop, toStop, proposedSlot, note }) {
      const { error } = await sb.from('routeRequests').insert({
        id: uuid(), driverId: _userId, driverName, driverPhone,
        routeName, fromStop, toStop, proposedSlot, note,
        status: 'pending', createdAt: now(),
      });
      if (error) throw error;
    },
    async all() {
      const { data } = await sb.from('routeRequests').select('*');
      return (data || []).sort((a, b) => b.createdAt - a.createdAt);
    },
    watchAll(cb) { return watch('reqs', 'routeRequests', null, () => requests.all(), cb); },
    async mine() {
      const { data } = await sb.from('routeRequests').select('*').eq('driverId', _userId);
      return (data || []).sort((a, b) => b.createdAt - a.createdAt);
    },
    async setStatus(id, status) {
      await sb.from('routeRequests').update({ status }).eq('id', id);
    },
  };

  // =========================== seat / ETA helpers ===========================
  function stopIndex(route, stopId) {
    return (route.stops || []).findIndex(s => s.id === stopId);
  }

  // Fare for a pickup->drop segment. Admins set per-segment prices stored on
  // the pickup stop as stop.faresTo[dropStopId]; falls back to the route's
  // base fareInr, then 0.
  function segmentFare(route, fromId, toId) {
    const s = (route.stops || []).find(x => x.id === fromId);
    const v = s && s.faresTo ? s.faresTo[toId] : undefined;
    const n = parseFloat(v);
    if (!isNaN(n)) return n;
    const base = parseFloat(route && route.fareInr);
    return isNaN(base) ? 0 : base;
  }

  // Ordered seat ids for a seats-per-row layout, e.g. [2,3] -> r0s0,r0s1,r1s0…
  function seatIdsFromLayout(layout) {
    const ids = [];
    (layout || []).forEach((cols, r) => { for (let c = 0; c < cols; c++) ids.push(`r${r}s${c}`); });
    return ids;
  }
  // Lowest-numbered free seat given a set of taken seat ids (or null if full).
  function firstFreeSeat(layout, taken) {
    return seatIdsFromLayout(layout).find(id => !(taken && taken.has(id))) || null;
  }

  function distanceMeters(lat1, lng1, lat2, lng2) {
    const R = 6371000, toRad = d => (d * Math.PI) / 180;
    const dLat = toRad(lat2 - lat1), dLng = toRad(lng2 - lng1);
    const a = Math.sin(dLat / 2) ** 2 +
      Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
    return 2 * R * Math.asin(Math.sqrt(a));
  }
  function pickupMinutes(trip, route, boardingStopId, avgKmh = 22) {
    const bi = stopIndex(route, boardingStopId);
    if (bi < 0) return null;
    if ((trip.currentStopIndex || 0) > bi) return null;
    const stop = route.stops[bi];
    if (trip.currentLat == null || trip.currentLng == null) return stop.offsetMinutes;
    const m = distanceMeters(trip.currentLat, trip.currentLng, stop.lat, stop.lng);
    const mins = Math.ceil(m / ((avgKmh * 1000) / 60));
    return mins < 1 ? 1 : mins;
  }

  // Schedule-based automatic progression: derives the shuttle's current/next
  // stop and interpolated position purely from the trip start time and the
  // admin-set per-stop offsetMinutes. No GPS or manual updates needed.
  function tripProgress(trip, route) {
    const stops = (route && route.stops) || [];
    if (!stops.length) return null;
    const started = trip && trip.startedAt ? trip.startedAt : null;
    if (!started) {
      return { reachedIndex: 0, nextIndex: stops.length > 1 ? 1 : 0,
        pos: { lat: stops[0].lat, lng: stops[0].lng }, completed: false, elapsedMin: 0, started: false };
    }
    const elapsedMin = (Date.now() - started) / 60000;
    let reached = Math.max(0, parseInt(trip.currentStopIndex, 10) || 0);
    for (let i = 0; i < stops.length; i++) if ((stops[i].offsetMinutes || 0) <= elapsedMin) reached = Math.max(reached, i);
    reached = Math.min(reached, stops.length - 1);
    let pos;
    if (reached >= stops.length - 1) {
      pos = { lat: stops[reached].lat, lng: stops[reached].lng };
    } else {
      const a = stops[reached], b = stops[reached + 1];
      const span = (b.offsetMinutes - a.offsetMinutes) || 1;
      const frac = Math.max(0, Math.min(1, (elapsedMin - a.offsetMinutes) / span));
      pos = { lat: a.lat + (b.lat - a.lat) * frac, lng: a.lng + (b.lng - a.lng) * frac };
    }
    const completed = elapsedMin >= (stops[stops.length - 1].offsetMinutes || 0);
    const nextIndex = Math.min(reached + 1, stops.length - 1);
    return { reachedIndex: reached, nextIndex, pos, completed, elapsedMin, started: true };
  }

  // Minutes until the shuttle is scheduled to reach a boarding stop.
  function scheduledPickupMinutes(trip, route, boardingStopId) {
    const bi = stopIndex(route, boardingStopId);
    if (bi < 0) return null;
    if (!trip || !trip.startedAt) return route.stops[bi].offsetMinutes || 0;
    const elapsedMin = (Date.now() - trip.startedAt) / 60000;
    const remaining = (route.stops[bi].offsetMinutes || 0) - elapsedMin;
    if (remaining <= 0) return null;
    return Math.ceil(remaining);
  }

  // "HH:mm" today as epoch ms.
  function slotToday(slot) {
    const [h, m] = (slot || '0:0').split(':').map(n => parseInt(n, 10) || 0);
    const d = new Date(); d.setHours(h, m, 0, 0);
    return d.getTime();
  }
  // Keep only departure slots later than now (small grace), sorted.
  function futureSlots(slots) {
    const cutoff = Date.now() - 60000;
    return (slots || []).filter(s => slotToday(s) >= cutoff).sort();
  }

  // =========================== SURVEYS ===========================
  const surveys = {
    async submit({ name, email, phone, pickupLocation, dropLocation, notes }) {
      const { error } = await sb.from('surveys').insert({
        id: uuid(), name, email, phone, pickupLocation, dropLocation, notes: notes || '',
        createdAt: now(),
      });
      if (error) throw error;
    },
    async all() {
      const { data, error } = await sb.from('surveys').select('*').order('createdAt', { ascending: false });
      if (error) throw error;
      return data || [];
    },
    async remove(id) {
      const { error } = await sb.from('surveys').delete().eq('id', id);
      if (error) throw error;
    },
  };

  // =========================== ARTICLES ===========================
  const articles = {
    async all() {
      const { data } = await sb.from('articles').select('*')
        .order('publishedAt', { ascending: false, nullsFirst: false })
        .order('createdAt', { ascending: false });
      return data || [];
    },
    async get(id) {
      const { data } = await sb.from('articles').select('*').eq('id', id).maybeSingle();
      return data;
    },
    async create({ title, slug, summary, body, coverImage, tags }) {
      const id = uuid();
      const row = {
        id, title, slug: slug || title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, ''),
        summary: summary || '', body: body || '', coverImage: coverImage || '',
        tags: tags || [],
        publishedAt: now(),
        createdAt: now(), updatedAt: now(),
      };
      const { error } = await sb.from('articles').insert(row);
      if (error) throw error;
      return id;
    },
    async update(id, fields) {
      fields.updatedAt = now();
      if (fields.title && !fields.slug) {
        fields.slug = fields.title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');
      }
      const { error } = await sb.from('articles').update(fields).eq('id', id);
      if (error) throw error;
    },
    async remove(id) {
      const { error } = await sb.from('articles').delete().eq('id', id);
      if (error) throw error;
    },
    // Upload cover image as base64 (stored in the row itself for simplicity)
    async uploadCover(id, base64) {
      const { error } = await sb.from('articles').update({ coverImage: base64, updatedAt: now() }).eq('id', id);
      if (error) throw error;
    },
  };

  return {
    uuid, now, setUserId, userId, unwatch,
    auth, adminAuth, driverAuth, users, admins, routes, trips, bookings, drivers, requests, articles, surveys, setBlock,
    stopIndex, segmentFare, seatIdsFromLayout, firstFreeSeat,
    pickupMinutes, tripProgress, scheduledPickupMinutes, futureSlots, slotToday,
  };
})();
