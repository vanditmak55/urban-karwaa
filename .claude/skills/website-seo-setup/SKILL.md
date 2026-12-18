---
name: website-seo-setup
description: End-to-end SEO setup for a company website - audit, titles and meta tags, sitemap, robots.txt, live deploy with backup, Google Search Console, Google Analytics, and off-site listing checklist. Use when asked to do SEO for a site, get a site onto Google, set up Search Console or Analytics, or "SEO setup karo".
---

# Website SEO setup

Takes one website from "not set up" to "indexable, measured and verified". Reply in the user's language, short and simple.

## Step 0 - Collect everything once

Look in the project folder first; ask only for what you cannot find. Ask in one message:

1. Live URL and local project folder
2. Business name, city or service area, main service (for titles)
3. Real phone, email and address (never invent these)
4. Hosting and how to upload (for example a saved FileZilla site the user has opened)
5. Which Google account owns Search Console and Analytics (the user signs in themselves)

In the same message list what will be changed outside this computer and ask for one approval:
upload changed files to the live server, create the Search Console property, submit the sitemap,
request indexing, create the Analytics account/property.

## Rules

- Never type passwords. The user signs in to Google and the FTP client.
- Accepting Analytics terms is the user's decision. Ask at that screen. Leave data sharing and marketing emails off.
- Back up every server file before overwriting it. Upload only the files you changed.
- Never upload `.env`, `.git`, `router.php`, backups or local test files.
- A local PHP server binds to `localhost` only. A custom router must block dotfiles and config files.
- Do not promise a ranking or a date. Indexing takes days to weeks; keyword ranking takes months.
- If the user says they already have a Search Console or Analytics property, reuse it.

## Step 1 - Baseline audit

```powershell
& "$HOME\.claude\skills\website-seo-setup\scripts\seo_audit.ps1" -Url https://example.in
```

Show the FAIL and WARN lines in simple words. Also check that any database or API host the site
depends on resolves in DNS; a dead backend breaks forms and blog pages.

## Step 2 - Code changes

Detect the stack first.

| Stack | What to do |
|---|---|
| Plain PHP | Use `templates/` (below) |
| Static HTML | Put the same tags in each page; write `sitemap.xml` by hand |
| WordPress | Use one SEO plugin (ask before installing) |
| Next.js / React | Use the framework's metadata and sitemap features |

PHP templates:

- `seo-config.php` -> `includes/seo-config.php`. Fill in every value. This is the only file that differs per site.
- `seo-head.php` -> `includes/seo-head.php`. Require it inside `<head>`, and delete the old `<title>` and description tags.
- `sitemap.php` -> site root.
- `robots.txt` -> site root, with the real domain.
- Sitemap rewrite from `server-rewrites.md` into `web.config` (IIS/Plesk Windows ignores `.htaccess`) or `.htaccess` (Apache).

Titles: `<Main service> in <City> | <Brand>`, about 60 characters or less, different on each page.
Descriptions: 50-160 characters, true to what the page says. Show the titles to the user before upload.

Analytics loads only after cookie consent. Set the consent cookie name and accept-button selector in the
config. If the site has no cookie banner, tell the user and add one before enabling Analytics. Mention
Analytics in the privacy policy.

Run `php -l` on changed files and open the pages locally before uploading.

## Step 3 - Deploy

Download the current server copies to `<project>_server_backup/`, compare them with local files, and stop
if the server has changes the local copy lacks. Then upload only the changed files and re-run the audit
on the live URL.

## Step 4 - Google Search Console

1. Confirm the domain resolves and loads.
2. Add a URL-prefix property for the exact live URL.
3. Verify with the HTML file method; upload the file to the site root and never delete it.
4. Submit `sitemap.xml` and confirm the status is Success.
5. Inspect the home page URL and click Request indexing.

## Step 5 - Google Analytics (GA4)

1. Create account, property (correct time zone and currency) and web data stream.
2. Put the `G-XXXXXXX` ID in `includes/seo-config.php` and upload.
3. Open the live site, accept cookies, and confirm the visit appears in Realtime.

Analytics is anonymous. Never send names, emails or phone numbers to it.

## Step 6 - Off-site (backlinks and listings)

Follow `off-site.md`. Draft the text for each listing; the user creates accounts and publishes.

## Step 7 - Report

Give a short table: step, done / pending / needs the user. Include the backup location, anything that
failed, and content problems found (placeholders, wrong phone numbers, broken links).
