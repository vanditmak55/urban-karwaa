-- Urban Karwa — fully-open data access for the MVP (applied to the live DB).
--
-- Goal: never hit "row-level security" or "permission denied" errors for any
-- add / remove / modify on any app table. This grants the public client roles
-- (anon + authenticated) full privileges AND adds permissive RLS policies.
--
-- SECURITY: this is intentionally wide open for an MVP/demo. Anyone with the
-- public anon key can read/write these tables. Tighten before production
-- (per-user row ownership + an admin role, authenticated-only writes).
--
-- Run with:
--   PGPASSWORD='...' psql "postgresql://postgres@db.<ref>.supabase.co:5432/postgres" -f this_file.sql

-- 1) Table/sequence privileges for the API roles (+ future tables).
grant usage on schema public to anon, authenticated;
grant all on all tables in schema public to anon, authenticated;
grant all on all sequences in schema public to anon, authenticated;
alter default privileges in schema public grant all on tables to anon, authenticated;
alter default privileges in schema public grant all on sequences to anon, authenticated;

-- 2) Permissive RLS policies (role PUBLIC = anon + authenticated).
do $$
declare t text;
begin
  foreach t in array array['users','drivers','shuttleTrips','shuttleBookings','shuttleRoutes','routeRequests','surveys','articles'] loop
    if to_regclass('public.'||quote_ident(t)) is not null then
      execute format('alter table public.%I enable row level security;', t);
      execute format('drop policy if exists "%s_all" on public.%I;', t, t);
      execute format('drop policy if exists "%s_public" on public.%I;', t, t);
      execute format('drop policy if exists "routes_read" on public.%I;', t);
      execute format('drop policy if exists "routes_write" on public.%I;', t);
      execute format('create policy "%s_public" on public.%I for all using (true) with check (true);', t, t);
    end if;
  end loop;
end $$;
