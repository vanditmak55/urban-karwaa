# Urban Karwaa

**A calmer way to work.** Urban Karwaa is a shared-shuttle commute service for Ahmedabad's everyday professionals — reserve a seat, track your ride live, and travel in comfort. This repo is the public website: passenger booking, a driver console, an admin console, and an insights/blog section, all in one vanilla-JS single-page app.

🔗 Live: deployed on Vercel · Backend: [Supabase](https://supabase.com) · Maps: Google Maps JS API

## Features

- **Passenger** — browse routes, book a seat with an interactive seat map, track a ride live on the map, view booking history, download a boarding pass.
- **Driver console** (`/driver`) — see today's assigned trips, route stops, and manage trip status.
- **Admin console** (`/admin`) — manage routes, trips, drivers, bookings, and articles.
- **Insights** (`/articles`) — a public blog/insights section with an admin editor for publishing posts.
- **Surveys** (`/survey`) — commuter survey capture.
- Google OAuth + email/password auth, with **isolated sessions per role** (passenger / driver / admin) so signing in as one role never bleeds into another, even in the same browser.

## Tech stack

This is a **dependency-free, build-free** vanilla JS SPA — no npm install, no bundler. Everything runs straight off static files:

- **UI**: plain HTML/CSS/JS, client-side hash-free router (`/js/app.js`)
- **Backend**: [Supabase](https://supabase.com) (Postgres + Auth + Realtime) via `supabase-js` loaded from a CDN
- **Maps**: Google Maps JavaScript API (places, geometry, live tracking)
- **Fonts**: Manrope, Bricolage Grotesque, Space Mono (Google Fonts)
- **Hosting**: [Vercel](https://vercel.com) (static hosting with an SPA rewrite, see `vercel.json`)

## Project structure

```
index.html          Single HTML shell — loads all scripts/styles, mounts the app
styles.css           All site styles (single stylesheet, CSS custom properties for theming)
js/
  config.js          Supabase client setup (passenger/admin/driver sessions), Maps API key
  api.js              Data layer — every Supabase table read/write, mirrors the backend schema
  ui.js               DOM helpers: navbar, footer, toasts, avatars, seat map rendering
  app.js              App bootstrap + router (maps URL paths -> view functions)
  views.js            Views: home, auth, booking flow, articles preview
  views2.js           Views: driver console, admin console, profile, static pages
  views3.js           Views: articles (public list + admin editor)
assets/              Images, icons, illustrations
*.sql                Supabase migrations (run these against your project — see below)
serve.py             Local static dev server (SPA fallback to index.html)
serve_https.py       Local HTTPS dev server (needed for Geolocation API over LAN)
vercel.json          Vercel SPA rewrite config
```

## Getting started

No build step — just serve the static files.

```bash
python serve.py 8088
# -> http://127.0.0.1:8088
```

For features that require a secure context (e.g. live driver GPS via `navigator.geolocation` over a LAN IP), use the HTTPS server instead with the included self-signed cert:

```bash
python serve_https.py 8443
# -> https://<your-lan-ip>:8443  (browser will warn on the self-signed cert — that's expected)
```

### Backend setup (Supabase)

The Supabase URL and anon key live in `js/config.js` (the anon key is a public, RLS-guarded client key — safe to ship). To point this at your own Supabase project:

1. Create a Supabase project.
2. Run the SQL migrations in this repo, in order, against it:
   - `articles_table.sql`
   - `articles_columns_migration.sql`
   - `admin_driver_auth_migration.sql`
   - `surveys_table_migration.sql`
   - `supabase_open_access.sql` (RLS policies)
3. Swap `SUPABASE_URL` / `SUPABASE_ANON` in `js/config.js` for your project's values.
4. Swap `MAPS_API_KEY` in `index.html` for your own Google Maps key.

## Deployment

The site is a static bundle — deploy the repo root as-is. `vercel.json` rewrites every path to `index.html` so client-side routes (`/booking`, `/driver`, `/admin`, `/articles`, OAuth redirect callbacks, etc.) resolve correctly on direct load and refresh.

## Routes

| Path | View |
|---|---|
| `/` | Home |
| `/book`, `/booking`, `/booked`, `/track`, `/bookings` | Booking flow |
| `/driver` | Driver console |
| `/admin` | Admin console |
| `/profile` | Passenger profile |
| `/articles`, `/articles/view?id=` | Insights list / single article |
| `/survey` | Commuter survey |
| `/about`, `/contact`, `/help` | Static pages |
