-- ===========================================================================
-- Urban Karwaa — patches the existing `articles` table with any columns the
-- app needs but the table doesn't have (it was likely created before
-- articles_table.sql existed, so that script's CREATE TABLE IF NOT EXISTS
-- never actually added these). Safe to run any number of times.
-- ===========================================================================

ALTER TABLE articles ADD COLUMN IF NOT EXISTS title TEXT;
ALTER TABLE articles ADD COLUMN IF NOT EXISTS slug TEXT DEFAULT '';
ALTER TABLE articles ADD COLUMN IF NOT EXISTS summary TEXT DEFAULT '';
ALTER TABLE articles ADD COLUMN IF NOT EXISTS body TEXT DEFAULT '';
ALTER TABLE articles ADD COLUMN IF NOT EXISTS "coverImage" TEXT DEFAULT '';
ALTER TABLE articles ADD COLUMN IF NOT EXISTS category TEXT DEFAULT 'general';
ALTER TABLE articles ADD COLUMN IF NOT EXISTS tags JSONB DEFAULT '[]'::JSONB;
ALTER TABLE articles ADD COLUMN IF NOT EXISTS status TEXT DEFAULT 'draft';
ALTER TABLE articles ADD COLUMN IF NOT EXISTS "publishedAt" BIGINT;
ALTER TABLE articles ADD COLUMN IF NOT EXISTS "createdAt" BIGINT NOT NULL DEFAULT (EXTRACT(EPOCH FROM NOW()) * 1000)::BIGINT;
ALTER TABLE articles ADD COLUMN IF NOT EXISTS "updatedAt" BIGINT NOT NULL DEFAULT (EXTRACT(EPOCH FROM NOW()) * 1000)::BIGINT;

-- Ask PostgREST to pick up the new columns immediately instead of waiting
-- for its next automatic schema cache refresh.
NOTIFY pgrst, 'reload schema';
