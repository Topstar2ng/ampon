# AMPON website, admin panel & member portal

The redesigned website and backend of the **Association of Meteorological Professionals of Nigeria (AMPON)**. It replaces [ampon.org](https://ampon.org), including the old vendor's member portal.

| | |
|---|---|
| Staging | https://ampon.techdavez.com (hidden from search engines, no ads) · admin at `/admin/` · members at `/portal` |
| Production (planned) | https://ampon.org |
| Repository | `techdavez:repositories/ampon`, branch `main` |
| Stack | Plain PHP 8.0+ (production runs 8.0) + MariaDB/MySQL. No framework or build step. Same architecture as the Techdavez CMS (techdavez.com). |
| Design & development | [Techdavez Integrated Systems](https://techdavez.com) (credited in the site footer) |

---

## 1. Goals of the redesign

1. **Modern, credible design** for a professional body that wants to be taken seriously by government, employers and international partners.
2. **Attract support and investors.** Every page leads to a clear next step: *Partner with us*, *Donate* or *Become a member*.
3. **Champion the climate cause.** Climate change and "Green Earth" are now a central message, with a dedicated page.
4. **SEO-friendly**, so AMPON ranks for searches about meteorology, climate resilience and professional membership in Nigeria.
5. **A real backend:** one admin panel for content, members, payments and messages, and a member portal for registration, dues and certificates.
6. **Keep what already works:** the events site, the Google AdSense account and AMPON's existing content.

## 2. What changed compared with the old site

| Area | Old site | New site |
|---|---|---|
| Look and feel | Bootstrap template with stock images (headphones, a city skyline) | Custom design system: navy, climate green and sunrise amber, with photos of Nigeria |
| Climate cause | Briefly mentioned on the donations page | Dedicated **Climate Action & Green Earth** page, plus a section on the home page |
| Investors and sponsors | One block of text and a bank account | **Partner & Invest** page: six ways to partner, partner benefits, transparency commitments, FAQ and an enquiry form |
| Donations | "Proceed to Payment" button that didn't go anywhere | **Online giving through Paystack** (card, transfer, USSD) with instant receipts, plus bank transfer and pledges |
| Membership | Vendor portal; certificates applied for separately | **New member portal:** apply online, email verification, approval workflow, dues online, downloadable PDF certificate, public verification |
| Content updates | Needed a developer | **Admin panel:** news, events, leadership, affiliations, figures, page SEO, newsletter, settings |
| Messages | Emailed only | Saved to an **admin inbox** with replies, notes and statuses; senders get an acknowledgement |
| News | Blog loaded by script (often empty) | News section with categories, search, RSS and share buttons, written in the admin |
| Credibility | Facts not sourced | Cited climate facts (NEMA/UNICEF, Global Commission on Adaptation, WMO, Nigeria's net-zero strategy) |
| Constitution | Plain page | Readable layout with a contents list. Text ported word for word |
| URLs | `about.php`, `donations.php`, `signin.php` | Clean URLs (`/about`, `/donate`, `/portal/login`). Old URLs redirect permanently |
| SEO | Generic titles, no sitemap, no structured data | Unique titles and descriptions, sitemap with news and events, structured data, social-sharing tags |
| Speed | jQuery, Bootstrap and 10+ plugin scripts | Small CSS and JS files, responsive WebP images, lazy loading |
| Tracking | A third-party visitor-tracking script and iframe (`tecspectratechnologies.com`) | Removed. Built-in privacy-friendly analytics; AdSense is the only third-party script |

## 3. Site map

| Page | URL | Purpose |
|---|---|---|
| Home | `/` | Who AMPON is, why weather and climate matter, programmes, partnering, latest news and next event, affiliations |
| About | `/about` | Purpose, objectives, membership strength, history, leadership (from the admin), affiliations |
| Climate Action | `/climate-action` | Climate risks, early warnings, five climate commitments, Green Earth, ways to help |
| Programmes | `/programmes` | ProCYM, ProWAM, Certification, AMPON Charity, training, awards |
| Membership | `/membership` | Benefits, the four categories (MMPN/AMPN/CMPN), how to join, FAQ |
| Partner & Invest | `/partner` | Partnership options and enquiry form |
| Donate | `/donate` | Online giving (when Paystack is connected), bank details, pledge form |
| News | `/news`, `/news/{slug}`, `/news/feed` | Articles from the admin, with RSS |
| Events | `/events`, `/events/{slug}` | Upcoming and past events from the admin |
| Verify a certificate | `/verify` | Public check of a membership number or certificate code |
| Contact | `/contact` | Address, phones, emails, form, map |
| Constitution, Privacy, Photo credits | `/constitution`, `/privacy`, `/credits` | Reference pages |
| **Member portal** | `/portal` | See section 9 |
| **Admin panel** | `/admin/` | See section 8 |

## 4. Design

- **Colours:** deep navy `#0B2A3F`, climate green `#22A06B` and sunrise amber `#F5A524` (carried over from the old gold, used for calls to action).
- **Fonts (Google Fonts):** *Sora* for headings, *Inter* for body text and *Instrument Serif* italic for highlighted words.
- **Logo mark:** a new SVG (`assets/img/brand/ampon-mark.svg`) based on the official emblem: a cloud, rain, an amber ring and a green leaf. The original emblem is kept at `assets/img/brand/ampon-emblem.png`.
- **Photography:** 13 openly licensed photos from Wikimedia Commons, credited on `/credits`. Real AMPON photos should replace them over time; admins can already upload their own for news, events and leaders.
- **Footer credit:** "Designed by Techdavez Integrated Systems" links to techdavez.com from every page.
- **Accessibility:** skip link, keyboard-friendly menus, visible focus outlines, alt text, and reduced motion when the visitor asks for it.

## 5. Content: sources and items to confirm

All organisation facts come from the existing ampon.org. New text such as headlines, the climate agenda and partnership options was written for the redesign. The 2023 Summit date (13 July 2023) comes from the countdown on events.ampon.org.

**Please confirm with AMPON before going live:**

1. **National President.** The old home page names *Osarenren Sylvester*, but the old history section names *Ridwan Bashir*. The site uses Ridwan Bashir. This name also prints on certificates (Admin → Leadership).
2. **Annual dues** for each category (Admin → Settings → Membership dues). They are 0 until set; while 0, certificates are issued on approval.
3. **Paystack account** for AMPON (see section 10).
4. **Climate commitments and partnership options** are worded as advocacy, not completed projects. Check they match AMPON's plans.
5. **Membership figures** on the home and About pages (Admin → Settings → Figures).
6. **Constitution Articles V–X** only had one-line summaries on the old site.

## 6. SEO

| Feature | Details |
|---|---|
| Titles and descriptions | Unique on every page and sized for search results. Admins can override any page's title and description (Admin → Pages & SEO); news posts have their own SEO fields |
| Headings | Exactly one H1 per page, and no skipped heading levels |
| Canonical URLs | Every page points to its `https://ampon.org/...` address. The 404 page has none |
| Structured data (JSON-LD) | `NGO`, `WebSite`, `WebPage`, `BreadcrumbList`, `AboutPage`, `ContactPage`, `FAQPage`, **`NewsArticle`** on posts and **`Event`** on events |
| Social sharing | Open Graph and Twitter tags; posts and events use their own image |
| Sitemap | `/sitemap.xml`, generated automatically, including every published post and event |
| robots.txt | Production: allows the public site, keeps `/admin/`, `/portal/` and `/pay/` out of search, and gives the AdSense crawler full access. Staging: blocks everything |
| Redirects | Old URLs redirect permanently: `index.php`, `about.php`, `donations.php`, `termsandcondition.html`, `signin.php` → `/portal/login`, `register.php` → `/portal/register`, `applycertificate.html` → `/portal`, `blog.php` → `/news` |
| Speed | WebP images in two sizes, lazy loading, width/height set, long caching for CSS and JS |
| Staging protection | Hidden from search engines three ways (meta tag, `X-Robots-Tag` header, robots.txt) |

## 7. Google AdSense

The old site's AdSense **Auto ads** (publisher `ca-pub-4636956940282386`) is kept:

- The ad script and `google-adsense-account` tag load **only on ampon.org**, never on staging. An admin can switch ads off in Settings.
- `/ads.txt` contains `google.com, pub-4636956940282386, DIRECT, f08c47fec0942fa0`.
- No ads on the 404 page, payment results, the portal or the admin.
- `/privacy` has the advertising-cookie disclosures and opt-out links AdSense requires.

**After go-live, in the AdSense dashboard:** check ampon.org shows as **Ready**, and turn on Google's consent message (CMP) for EEA, UK and Swiss visitors under *Privacy & messaging*.

## 8. Admin panel (`/admin/`)

Built on the same architecture and conventions as the techdavez.com admin.

| Section | What it does |
|---|---|
| **Dashboard** | Approved/pending members, dues and donations this year, new messages, 30-day traffic chart, applications to approve, latest payments, recent activity, setup reminders |
| **Analytics** | Page views and unique visitors (7 days to 12 months), top pages, traffic sources, referrers, countries, devices, browsers; bots counted separately |
| **Members** | Filter by status, category, state and dues; search; **approve in bulk**; export CSV; add members by hand; **import a CSV** from the old portal (optionally emailing activation links) |
| **Member record** | Full details, passport photo and documents (stored privately), approve with automatic number (e.g. `AMPON/MMPN/2026/0001`) or decline with a reason, suspend/reinstate, edit details, record dues paid offline, download the certificate, resend emails, internal notes, history |
| **Payments** | Dues and donations with totals; confirm pledges and bank transfers (emails a receipt); re-check Paystack; record offline donations; export CSV |
| **Inbox** | Contact, partnership and donation messages; reply by email from the admin; statuses and notes |
| **News** | Rich-text editor with image upload, cover image, categories, featured, scheduled publishing, SEO fields, view counts |
| **Events** | Dates, venue, programme, image, registration link, highlight on the home page |
| **Leadership / Affiliations** | People and partner organisations shown on the site (with photos/logos and ordering) |
| **Pages & SEO** | Override any page's title and description, with a live Google-style preview |
| **Newsletter** | Compose with the editor, send a test, send to subscribers, approved members or both; batched sending with progress; subscriber list with double opt-in, export and one-click unsubscribe |
| **Settings** | Contacts, website figures, dues, bank account, Paystack keys, registration lists (employers, institutions, centres), email/SMTP with test send, 2FA requirement, analytics retention, ads switch |
| **Admin users** | Invite by email, six roles (Super admin, Admin, Membership officer, Finance, Editor, Viewer), deactivate, reset 2FA |
| **Activity log, System** | Who did what and when; health checks, email log and one-click database updates |

**Security:** CSRF tokens on every form; lockout after 5 failed logins per IP or 10 per account in 15 minutes; **two-step verification required for every admin** (authenticator app, 8 one-time recovery codes, "trust this browser for 30 days"; a super admin can relax this in Settings or reset an admin who lost their phone); 2-hour idle timeout; secure, HttpOnly cookies; role-based access to each section; uploads checked by real file content; rich text cleaned through an allow-list; member documents stored **outside the web root**.

## 9. Member portal (`/portal`)

1. **Apply** (`/portal/register`): choose Professional, Associate, Student or Corporate; category-specific questions (employer, certificate class, post-training centre, institution, organisation details); passport photo and supporting documents; password.
2. **Confirm email:** the application then goes to the Membership Committee, and the notification email receives an alert.
3. **Approval:** an admin approves (assigning the next membership number) or declines with a reason; the applicant is emailed either way.
4. **Dues:** members pay the year's dues **online via Paystack**, or report a **bank transfer** for the secretariat to confirm.
5. **Certificate request** (`/portal/certificate-request`): approved members request their membership certificate, choose the name order printed on it and give a delivery address, then pay the application fee online (fee + processing charge) or report a bank transfer (fee only). Admin → **Certificates** lists paid requests to print (CSV export), **Mark issued** emails the member and unlocks the soft copy, and the hard copy is marked received by the member or an admin. Fee, processing charge (on/off and %) and whether this year's dues must be paid first are set in Settings → Membership certificate requests. Members who had a certificate on the old portal were carried over as issued.
   The soft copy is a branded **PDF certificate** with the member's number, validity date and a verification code, signed by the National President and Secretary General.
6. **Verification:** anyone can confirm a certificate at `/verify`.
7. **Optional two-step verification** (Portal → Security & 2FA): members scan a QR code with Google Authenticator, Microsoft Authenticator or Authy, get 8 recovery codes, and can trust a browser for 30 days. Members are emailed when it is turned on or off. Every way into an account (password, reset link, email confirmation) asks for the code when it is on. If a member loses their phone, an admin can reset it from the member's record.
8. Members can update their details, change their password and reset a forgotten one. Members imported from the old portal activate their account with "Forgot your password?".

### Features carried over from the old portal (added 2026-11-01)

- **Elections** (Admin → Elections, Portal → Elections): National, Zonal or BOT elections with positions, an application window and a voting window; the stage follows the dates. Members apply with a manifesto, admins clear or decline them (members are emailed), members vote once per position on a secret ballot (who voted is stored apart from the ballots), and results are published when admins choose, with CSV export. Rules in Settings → Elections (defaults as on the old portal: only professional members with this year's dues contest; certified members with dues for this year or last vote).
- **Messages to members** (Admin → Messages to members, Portal → Messages): send to all approved members, one category or one member; messages land in the portal inbox with an unread count, an optional email copy goes out via cron (40 per run), and members can reply.
- **Member articles** (Portal → My articles): members submit articles with an optional cover image and PDF; they wait in Admin → News as "Awaiting review"; editors publish or return them with a note, and the author is emailed.
- **Comments and star ratings** on news posts: members' comments appear at once, visitors' comments wait in Admin → Comments; admins can reply as AMPON. One rating per member or browser. Switch off in Settings → Community.
- **"Prove you are human"** sum on the registration form, alongside the existing spam protection.
- **Dues dashboard** on Admin → Payments: revenue for the last 12 months by type, and this year's dues collected against expected.

## 10. Payments (Paystack)

1. AMPON creates a Paystack account (paystack.com) in the Association's name and completes verification.
2. Admin → Settings → Online payments: paste the **Public key** and **Secret key** (test keys first, then live keys).
3. In Paystack → Settings → API Keys & Webhooks, set **Webhook URL** to `https://ampon.org/pay/webhook` and **Callback URL** to `https://ampon.org/pay/callback`.

Amounts are always checked with Paystack on the server before a payment is recorded; webhooks are verified by their signature; receipts are emailed automatically. Until keys are added, the site falls back to bank transfer and pledges.

## 11. Forms and email

- Website forms (contact, partner, donation notice, newsletter) have spam protection (honeypot, signed time token, rate limits) and save to the database, with a backup copy in `~/ampon-data/submissions.jsonl`.
- Email is sent from the site's own domain; set an SMTP mailbox in Settings for best deliverability. Every email is logged (Admin → System).
- **Staging:** admin notifications currently go to techdavez@gmail.com so test sign-ups don't reach AMPON. Change *Settings → Email → Send notifications to* back to mail2ampon@gmail.com (or AMPON's preferred address) at go-live.

## 12. Project structure

```
public/                      → the website's document root
  .htaccess                  clean URLs, routes, redirects, HTTPS, security headers, caching
  index.php … credits.php    public pages; news.php, news-post.php, event.php, verify.php
  submit.php, pay.php        form handler; payments (donate, dues, callback, webhook)
  newsletter.php             subscription confirm / unsubscribe
  admin/                     admin panel (pages, ajax/, css/, js/, includes/)
  portal/                    member portal
  includes/                  config, db, core (auth, mail, uploads), members, payments,
                             content, analytics, newsletter, pdf (certificate), header/footer
    config.php               organisation defaults and site settings (in git)
    config.local.php         database credentials (server only, NOT in git)
  database/                  migrate.php, create-admin.php, migrations/ (numbered)
  cron/run.php               scheduled jobs
  lib/                       SMTPMailer, TOTP (2FA), FPDF (certificates)
  uploads/                   admin-uploaded images (scripts blocked)
~/ampon-data/                outside the web root: private member files, backup logs, secret key
tools/router.php             local preview router
deploy.sh                    deployment (rsync + database updates)
```

## 13. Running and deploying

**Local** (Docker, like techdavez.com):

```bash
docker run -d --name ampon-mariadb -e MARIADB_ROOT_PASSWORD=root -e MARIADB_DATABASE=ampon \
  -e MARIADB_USER=ampon -e MARIADB_PASSWORD=ampon -p 127.0.0.1:3308:3306 mariadb:11.4
docker run -d --name ampon-mail -p 127.0.0.1:8026:8025 -p 127.0.0.1:1026:1025 axllent/mailpit
# public/includes/config.local.php → DB_HOST 127.0.0.1, DB_PORT 3308, ampon/ampon/ampon
php public/database/migrate.php localhost:8090
php public/database/create-admin.php you@example.com "Your Name" super_admin localhost:8090
php -S localhost:8090 -t public tools/router.php
```
In Admin → Settings → Email set SMTP host `127.0.0.1`, port `1026`, security `none`; read mail at http://localhost:8026.

**Deploy to staging:** `./deploy.sh` (uploads files without touching the server's `config.local.php` or uploads, then runs database updates).

**Server setup (already done on staging):** database `techkyff_ampon`; `includes/config.local.php` with its credentials; cron every 5 minutes:
`*/5 * * * * /usr/local/bin/php /home/techkyff/ampon.techdavez.com/cron/run.php ampon.techdavez.com`

**New admin from the command line:** `php database/create-admin.php email "Name" role host` prints a set-password link.

## 14. Go-live checklist (moving to ampon.org)

1. **Back up** the current ampon.org files and database.
2. **Export the old portal's members** (name, email, phone, category, membership number, state, employer…) to CSV. Import them in Admin → Members → Import, ticking "email an activation link" when ready.
**Done 2026-11-01:** site live on ampon.org; old portal data imported with `tools/import-old-portal.php` (416 members, 637 subscribers); old files moved to `~/backups/ampon.org-old-site-20261101/` on the server; old database `tecsfrzo_ampon_db` left untouched.

3. **Create the production database** and `includes/config.local.php` on the ampon.org server (Tecspectra hosting, SSH alias `tecspectra`, docroot `~/ampon.org`); deploy with `./deploy.sh production`. Each production deploy first backs up the live files and database to `~/backups/` on that server (last 5 kept). The account runs PHP 8.0 for every site and per-domain PHP is disabled, so the code must stay PHP 8.0 compatible (no `never`, enums, `readonly`, etc.).
4. **Remove the old portal files** (`signin.php`, `register.php`, `applycertificate.html`, `blog.php`, `forms/`, old `assets/vendor/`) once the import is checked; the new `.htaccess` redirects their URLs.
5. **Settings:** notification email, SMTP, dues, Paystack live keys and webhook, figures. Invite AMPON's admins with suitable roles and require 2FA.
6. **Cron** on the production server (path and host for ampon.org).
7. **Check:** robots.txt allows crawling; page source shows `index, follow` and the AdSense script; `/ads.txt`; old URLs redirect; a test registration, dues payment (Paystack test mode first) and contact message all work.
8. **Cloudflare:** purge the cache. **Search Console:** verify ampon.org and submit `/sitemap.xml`. **AdSense:** see section 7.

## 15. Suggested next steps

- Replace stock photos with real AMPON photos; supply the official logo as a vector file.
- Publish news regularly: it helps SEO and AdSense revenue.
- Publish an annual impact report to support the transparency promises made to partners.
- Possible extensions: member directory, CPD/training records, event registration with payment, SMS reminders for dues.
