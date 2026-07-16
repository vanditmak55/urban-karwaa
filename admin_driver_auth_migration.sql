-- ===========================================================================
-- Urban Karwaa — Admin allowlist + driver email-claim support.
-- Run this in the Supabase SQL Editor.
-- ===========================================================================

-- 1) Admin allowlist: uses the pre-existing `admin` table (id, created_at,
-- name, emails) — a Google sign-in is allowed into /admin if its email
-- matches a row's `emails` column. Just make sure the app (anon +
-- authenticated roles, via the public anon key) can actually read/write it.
ALTER TABLE admin ENABLE ROW LEVEL SECURITY;
DROP POLICY IF EXISTS "admin_public" ON admin;
CREATE POLICY "admin_public" ON admin FOR ALL USING (true) WITH CHECK (true);
GRANT ALL ON admin TO anon, authenticated;
GRANT ALL ON ALL SEQUENCES IN SCHEMA public TO anon, authenticated;

-- 2) Drivers: allow an admin to pre-create a driver profile by email before
-- that person has ever signed in, then "claim" it (re-key to the real auth
-- user id) on the driver's first Google sign-in.
ALTER TABLE drivers ADD COLUMN IF NOT EXISTS email TEXT;
CREATE UNIQUE INDEX IF NOT EXISTS drivers_email_key ON drivers (email) WHERE email IS NOT NULL;

-- 3) Survey: add a free-text "Describe your needs" field.
ALTER TABLE surveys ADD COLUMN IF NOT EXISTS notes TEXT;
