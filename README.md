# Urban Karwaa

PHP website for the Urban Karwaa office shuttle service. Data is stored in Supabase.

## Run locally

1. Copy `.env.example` to `.env` and fill in the values.
2. Run `php -S localhost:8899 router.php` and open http://localhost:8899.

## Deploy

The live site runs on IIS (Plesk Windows) and is uploaded by FTP. It uses `web.config`.
Do not upload `.env` from your computer, `router.php` or `.git`.

Vercel cannot run PHP, so automatic Vercel deployment is turned off in `vercel.json`.

## SEO

The reusable SEO setup skill is in `.claude/skills/website-seo-setup/`.
To use it in other projects, copy that folder to `.claude/skills/` in your user folder.
