# AMPON website: handover for Claude

AMPON is the Association of Meteorological Professionals of Nigeria. This project is the public website plus a full backend, built by Techdavez Integrated Systems and live at **https://ampon.org** since 1 November 2026. `README.md` documents the features in detail; this file covers what you need to keep working on the project safely.

The architecture is plain PHP (no framework or build step) with MariaDB tables prefixed `am_` and numbered migrations. It mirrors the techdavez.com CMS.
- **Admin panel:** `/admin/`
- **Member portal:** `/portal`
- **Payments:** Paystack

## Servers and access

SSH aliases are defined in `~/.ssh/config` on each machine. Each machine has its own key, authorised in that cPanel under **SSH Access → Manage SSH Keys**. No secrets are kept in this repo.

| What | Where |
|---|---|
| Git repo (bare) | **Tecspectra cPanel**, account `tecsfrzo`: `/home/tecsfrzo/repositories/ampon` (outside the web root). Remote `origin` = `tecspectra:repositories/ampon`, branch `main`. Since 7 Nov 2026 this replaces the earlier copy on the Techdavez account (`techdavez:repositories/ampon`), which is no longer pushed to. |
| GitHub copy | Private repo `https://github.com/Topstar2ng/ampon`, remote `github` (HTTPS, signs in through Git Credential Manager). Added 21 Dec 2026. Push `main` here too. |
| Live site | Tecspectra hosting (Namecheap shared cPanel), account `tecsfrzo`, SSH alias **`tecspectra`**. Docroot `~/ampon.org`. |
| Live database | `tecsfrzo_amponweb`, with its own user. Credentials are only in the server file `~/ampon.org/includes/config.local.php`, which is never in git and never deployed over. |
| Private files | `~/ampon-data` on the live server (outside the web root): member photos and documents, plus `secret.key`. |
| Old site database | `tecsfrzo_ampon_db`. Keep it untouched: it's the source for imports and for rollback. It stores **plain-text passwords**, and its old code used the cPanel account password. Read it through a temporary `umask 077` defaults file, then delete that file. |
| Backups | On the live server in `~/backups/`: full pre-go-live backup `ampon.org-20261101-0129`, old site files `ampon.org-old-site-20261101`, and automatic `*-predeploy` backups (the last 5 are kept). A copy of the pre-go-live backup is on the Mac in `backups/`, which is git-ignored. |
| Cron | Live server, every 5 minutes: `/usr/local/bin/php /home/tecsfrzo/ampon.org/cron/run.php ampon.org`. The other cron lines on that account belong to other sites, so never replace the crontab. |
| Staging | **Removed** on 2026-11-01: files, database, cron and SSL deleted. The `ampon.techdavez.com` subdomain entry is waiting to be removed by hand in cPanel. |

The `tecsfrzo` account also hosts **other client sites** (e.g. al-bayyinahschools.com and the eazy-schools, agrometeo and tecspectratechnologies subdomains). Touch only `~/ampon.org`, `~/ampon-data`, `~/backups/ampon.org-*`, `~/repositories/ampon`, `~/ampon-handover` and AMPON's own database.

## Hard constraints

- **PHP 8.0 only.** The live account runs PHP 8.0 for every site and per-domain PHP is disabled, so never change the account-wide version. Don't use PHP 8.1+ features: `never` return types, enums, `readonly`, first-class callables `f(...)`, `new` in parameter defaults, or `array_is_list`. `match`, `str_starts_with` and nullsafe `?->` are fine. An unbracketed `a ? b : c ?: d` is a parse error, so add brackets. Test under PHP 8.0 before every deploy (see Testing).
- **No `rsync --delete`** to production. `deploy.sh` deliberately leaves files on the server that aren't in the repo.
- **Footer credit:** the footer reads "Designed by Tecspectra Technologies Ltd", linked to https://tecspectratechnologies.com/ (changed from the Techdavez credit on 22 Dec 2026, at the user's request). Keep it.
- **Bump `ASSET_VERSION`** in `public/includes/config.php` whenever CSS or JS changes. Cloudflare sits in front of ampon.org.
- **Don't publish secrets:** don't print `config.local.php`, Paystack keys, SMTP passwords or member data in logs, commits or chat.

## Working on it

```bash
git clone tecspectra:repositories/ampon && cd ampon
./deploy.sh production      # backup → rsync public/ → run migrations, on tecspectra:ampon.org/
```

`./deploy.sh` with **no argument still targets the old staging host, which no longer exists.** Always pass `production`, or update the script.

- **Local dev:** Docker containers `ampon-mariadb` (port 3308) and `ampon-mail` (Mailpit, port 8026), with `php -S localhost:8090 -t public tools/router.php`. The local `config.local.php` points at the Docker database.
- **Testing under PHP 8.0:** build an image from `php:8.0-cli-alpine` with `pdo_mysql mysqli gd`. The Debian `php:8.0-cli` image can no longer install packages. Point it at a throwaway database in `ampon-mariadb` and lint every file (`php -l`). Then run the migrations, `create-admin.php` and `cron/run.php`, and crawl public, portal and admin pages. To test logged-in pages, write a session file directly (`AMPONSESS` cookie, keys `admin_id`, `member_id`, `csrf_token`) and give the QA admin `totp_enabled=1`. Forms using `form_guard()` reject posts made less than 3 seconds after the page loads. The PHP error log must end up empty.
- **Settings are cached per request:** `getSetting()` caches for the whole request, so a test that changes a setting and reads it back in the same PHP process sees the old value.
- **macOS tools:** the Mac's `openrsync` doesn't list deletions, so compare `find` lists instead. In zsh, quote globs like `--include='*.php'`.
- **Commits:** commit and push to `main` on `origin` (Tecspectra) and on `github` after each change.
- **Deploying from Windows:** that machine has no `rsync`, so `deploy.sh` can't run there. Instead, run its backup block over SSH, compare checksums of the tracked `public/` files with the server (`sha256sum -c`), `scp` only the files that differ, then run `database/migrate.php ampon.org`. Pushing is version control only; deploying is the separate `deploy.sh` step.

## What's built

Each of these has a numbered migration in `public/database/migrations/` (001 to 008 are applied on the live site).
- Public site and News: comments (visitors' comments moderated) and star ratings.
- Member portal:
  - registration with spam protection and the "prove you are human" sum
  - dues via Paystack or a reported bank transfer
  - optional member two-step verification
  - messages inbox
  - elections
  - member articles
- **Certificate requests:**
  - **How members request:** members request through `/portal/certificate-request`, or through the public page `/certificate`, which emails a one-time sign-in link to the address on file.
  - **Settings:** the fee, the processing charge (on/off and %) and the dues rule are in Settings.
  - **Admin:** Admin → Certificates handles printing, issuing (which unlocks the PDF soft copy) and marking the hard copy delivered.
- **Dues owed from the registration year** (migration 006, live since 22 Dec 2026):
  - Members owe every year from their registration year (`created_at`) up to this year, but never before Settings → **Count dues from (year)** (`dues_start_year`, default 2024).
  - A member is current only when every year is paid. Paid years are kept in `am_dues_years`, and one payment can cover several years (`am_payments.dues_years`).
  - Members pay any number of years, oldest first. Admins record a range of years on the member page.
  - Keep `duesOutstandingYears()` (PHP) and `duesOutstandingSql()` (SQL) in step.
  - No dues history came over from the old portal: its `membership_dues` table held only 1 unconfirmed row.
- **Outgoing email limit** (migration 008, live since 22 Dec 2026): the host drops mail above about 200 an hour per domain, while `mail()` still returns true and `am_email_log` says "sent". Newsletters and message copies therefore pause at Settings → Email → **Most emails per hour** (`mail_hourly_limit`, default 150; every email in the last hour counts) and cron carries on later. Bounces go to `mail2ampon@ampon.org` (`MAIL_BOUNCE`), because `no-reply@ampon.org` has no mailbox and the domain's default address is set to `:fail:`. The server's mail system also rejects any line over 4096 characters, so `sendHtmlMail()` sends the body as base64 in 76-character lines; keep that (before this, every long newsletter bounced).
- **Admin panel:**
  - roles, with 2FA required for every admin
  - members, imports and bulk delete of spam applications
  - payments with a revenue and dues dashboard
  - elections, messages to members, comments
  - news (including member articles awaiting review)
  - newsletter, settings, activity log
- **Old portal import:** done with `tools/import-old-portal.php`. It brought over 416 members and 637 subscribers. 151 old certificates were marked issued, and 7 old paid requests were queued as paid.

## Open items (as of 7 Nov 2026)

1. **2FA rule (Techdavez standing rule):** done in migration 007 (live since 22 Dec 2026). Members must use two-step verification: a 6-digit code by email (10 minutes, at most 5 per member per 15 minutes), or an authenticator app with recovery codes if they set one up. "Trust this browser" skips it for 30 days. Super admins switch it in Settings → Security (`member_2fa_required`); `admin_2fa_required` is also super-admin only now. Email codes depend on mail reaching inboxes (DMARC is in place, item 6).
2. **Unconfirmed old certificate payments:** 24 payments (₦76,000; 21 by current members, 3 by emails not in the member list) were recorded on the old site but never confirmed by an admin. The user is checking them against Paystack. Genuine ones should become `paid` certificate requests. Each affected member has a "Certificate payment … not confirmed" note on their record.
3. **Spam applications:** 62 members are pending, of whom about 49 are bot or spam accounts (IDs 358–402, 410–412 and 354). The user deletes them with Admin → Members → Pending → **Delete selected**. Deleting from the command line was blocked by the permission system.
4. **Paystack keys are not set**, so only bank transfers work for dues, certificates and donations. Add the keys in Settings, test in test mode first, and set the webhook to `https://ampon.org/pay/webhook`.
5. **Dues amounts:** Professional dues are currently set to ₦144, which looks like a test value. Confirm all dues amounts with the user.
6. **DMARC:** done 22 Dec 2026. Cloudflare TXT record at `_dmarc`: `v=DMARC1; p=none; rua=mailto:mail2ampon@ampon.org`. SPF and DKIM pass, and mail goes through the server's mail system (no SMTP set). Daily aggregate reports arrive at mail2ampon@ampon.org; once they look clean for a few weeks, consider `p=quarantine`.
7. **Activation emails:** no activation emails have been sent to imported members yet. Wait for the user's go-ahead.
8. **National President:** which name prints on certificates is unconfirmed with the client (Ridwan Bashir or Osarenren Sylvester).
9. **cPanel password:** the `tecsfrzo` cPanel account password should be changed, because the old site stored it in plain text. Eventually drop or clear the old database's password column.
10. **Tecspectra remote app:** `remote/` was Tecspectra's Remote Assistant Platform, not part of AMPON. It was moved into the old-site backup. Restore it only if Tecspectra asks.
11. **Staging subdomain:** remove the `ampon.techdavez.com` subdomain entry, and its DNS record if any, by hand in cPanel.
