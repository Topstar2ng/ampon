# AMPON website

Redesign of [ampon.org](https://ampon.org) — Association of Meteorological Professionals of Nigeria.
Plain PHP 8 (no framework, no build step), one stylesheet, one small script.

- **Staging:** https://ampon.techdavez.com (always `noindex`)
- **Repository:** `techdavez:repositories/ampon` (branch `main`)

## Structure

```
public/                 → deployed to the document root
  index.php, about.php, climate-action.php, programmes.php, membership.php,
  partner.php, donate.php, events.php, contact.php, constitution.php,
  privacy.php, credits.php, 404.php
  submit.php            form handler (contact, partner, donation, newsletter)
  sitemap.php / robots.php / manifest.php   served as sitemap.xml, robots.txt, site.webmanifest
  includes/config.php   ← organisation facts, contacts, stats, leadership, nav (edit here)
  includes/photos.php   photo registry + licence credits
  assets/               css, js, images (WebP, 800w + 1600w)
tools/router.php        local dev router
source-photos/          original photos (not in git)
```

## Local development

```
php -S localhost:8080 -t public tools/router.php
```

## Deploy

```
./deploy.sh              # staging
```

Form submissions are e-mailed to `MAIL_TO` and also appended to `~/ampon-data/submissions.jsonl`
(outside the web root, created automatically). Newsletter sign-ups go to `~/ampon-data/newsletter.csv`.

## Going live on ampon.org

The member portal (sign-in, registration, certificates, blog, `forms/`) stays on the existing application.
The new pages replace the old `index.php`, `about.php`, `contact.php`, `constitution.php`; `donations.php`
301-redirects to `/donate`. Before switching:

1. Back up the current ampon.org document root.
2. Merge `public/.htaccess` with any rules the portal already uses.
3. Deploy with `PROD_TARGET=... ./deploy.sh production` (never uses `--delete`).
4. Confirm `https://ampon.org/robots.txt` allows crawling, then submit `/sitemap.xml` in Google Search Console.
