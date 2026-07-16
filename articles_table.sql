-- ===========================================================================
-- Urban Karwaa — Articles table
-- Run this in the Supabase SQL Editor to create the articles table.
-- ===========================================================================

CREATE TABLE IF NOT EXISTS articles (
  id          UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  title       TEXT NOT NULL,
  slug        TEXT NOT NULL,
  summary     TEXT DEFAULT '',
  body        TEXT DEFAULT '',
  "coverImage" TEXT DEFAULT '',
  category    TEXT DEFAULT 'general',
  tags        JSONB DEFAULT '[]'::JSONB,
  author      TEXT DEFAULT 'Admin',
  status      TEXT DEFAULT 'draft' CHECK (status IN ('draft', 'published')),
  "publishedAt" BIGINT,
  "createdAt"   BIGINT NOT NULL DEFAULT (EXTRACT(EPOCH FROM NOW()) * 1000)::BIGINT,
  "updatedAt"   BIGINT NOT NULL DEFAULT (EXTRACT(EPOCH FROM NOW()) * 1000)::BIGINT
);

-- Index for fast lookups by status and publish date
CREATE INDEX IF NOT EXISTS idx_articles_status ON articles (status);
CREATE INDEX IF NOT EXISTS idx_articles_published_at ON articles ("publishedAt" DESC NULLS LAST);
CREATE INDEX IF NOT EXISTS idx_articles_slug ON articles (slug);

-- Enable Row Level Security
ALTER TABLE articles ENABLE ROW LEVEL SECURITY;

-- Public read access for all articles (anyone can view, including drafts)
CREATE POLICY "Anyone can read all articles"
  ON articles FOR SELECT
  USING (true);

-- Authenticated users can insert articles
CREATE POLICY "Authenticated users can insert articles"
  ON articles FOR INSERT
  TO authenticated
  WITH CHECK (true);

-- Authenticated users can update articles
CREATE POLICY "Authenticated users can update articles"
  ON articles FOR UPDATE
  TO authenticated
  USING (true)
  WITH CHECK (true);

-- Authenticated users can delete articles
CREATE POLICY "Authenticated users can delete articles"
  ON articles FOR DELETE
  TO authenticated
  USING (true);

-- Enable realtime for the articles table
ALTER PUBLICATION supabase_realtime ADD TABLE articles;
