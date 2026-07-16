-- ===========================================================================
-- Urban Karwaa — Surveys table: pickup/drop location migration
-- Run this in the Supabase SQL Editor to switch the enquiry form's single
-- "location" field to separate pickup and drop locations.
-- ===========================================================================

ALTER TABLE surveys ADD COLUMN IF NOT EXISTS "pickupLocation" TEXT DEFAULT '';
ALTER TABLE surveys ADD COLUMN IF NOT EXISTS "dropLocation" TEXT DEFAULT '';

-- Backfill new columns from the old single-field responses, then drop it.
UPDATE surveys SET "pickupLocation" = location WHERE "pickupLocation" = '' AND location IS NOT NULL;
ALTER TABLE surveys DROP COLUMN IF EXISTS location;
