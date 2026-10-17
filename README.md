# AMPON website redesign

The redesigned website of the **Association of Meteorological Professionals of Nigeria (AMPON)**. It replaces the public pages of [ampon.org](https://ampon.org).

| | |
|---|---|
| Staging | https://ampon.techdavez.com (hidden from search engines, no ads) |
| Production (planned) | https://ampon.org |
| Repository | `techdavez:repositories/ampon`, branch `main` |
| Stack | Plain PHP 8, one CSS file, one small JS file. No framework, database or build step. |
| Design & development | [Techdavez Integrated Systems](https://techdavez.com) (credited in the site footer) |

---

## 1. Goals of the redesign

1. **Modern, credible design** for a professional body that wants to be taken seriously by government, employers and international partners.
2. **Attract support and investors.** Every page leads to a clear next step: *Partner with us*, *Donate* or *Become a member*.
3. **Champion the climate cause.** Climate change and "Green Earth" are now a central message, with a dedicated page.
4. **SEO-friendly**, so AMPON ranks for searches about meteorology, climate resilience and professional membership in Nigeria.
5. **Keep what already works:** the member portal, the events site, the Google AdSense account and AMPON's existing content.

## 2. What changed compared with the old site

| Area | Old site | New site |
|---|---|---|
| Look and feel | Bootstrap template with stock images (headphones, a city skyline) | Custom design system: navy, climate green and sunrise amber, with photos of Nigeria |
| Climate cause | Briefly mentioned on the donations page | Dedicated **Climate Action & Green Earth** page, plus a section on the home page |
| Investors and sponsors | One block of text and a bank account | **Partner & Invest** page: six ways to partner, partner benefits, transparency commitments, FAQ and an enquiry form |
| Donations | "Proceed to Payment" button that didn't go anywhere | Bank details with a copy button, plus a form to tell AMPON about a gift |
| Credibility | Facts not sourced | Cited climate facts (NEMA/UNICEF, Global Commission on Adaptation, WMO, Nigeria's net-zero strategy) |
| Constitution | Plain page | Readable layout with a contents list. Text ported word for word |
| URLs | `about.php`, `donations.php` | Clean URLs (`/about`, `/donate`). Old URLs redirect permanently |
| SEO | Generic titles, no sitemap, no structured data | Unique titles and descriptions, sitemap, structured data, social-sharing tags |
| Speed | jQuery, Bootstrap and 10+ plugin scripts | Small CSS and JS files, responsive WebP images, lazy loading |
| Forms | Basic | Spam protection, rate limiting, email notifications and a backup log |
| Mobile | Template behaviour | Designed and tested at phone width (390px) |
| Tracking | A third-party visitor-tracking script and iframe (`tecspectratechnologies.com`) | Removed. AdSense is the only third-party script |

## 3. Site map

| Page | URL | Purpose |
|---|---|---|
| Home | `/` | Who AMPON is, why weather and climate matter, programmes, partnering, affiliations |
| About | `/about` | Purpose, nine constitutional objectives, membership strength, history timeline, leadership, affiliations |
| Climate Action | `/climate-action` | Nigeria's climate risks, the case for early warnings, five climate commitments, Green Earth, ways to help |
| Programmes | `/programmes` | ProCYM, ProWAM, Certification, AMPON Charity, training, awards |
| Membership | `/membership` | Benefits, the four membership categories (MMPN/AMPN/CMPN), how to join, FAQ |
| Partner & Invest | `/partner` | Partnership options for sponsors and investors, and an enquiry form |
| Donate | `/donate` | What donations fund, bank details, donation form |
| Events | `/events` | Types of events, the 2023 Summit, link to events.ampon.org |
| Contact | `/contact` | Address, phone numbers, emails, form, map |
| Constitution | `/constitution` | Full constitution with a contents list |
| Privacy & cookies | `/privacy` | Data protection and the AdSense cookie disclosures |
| Photo credits | `/credits` | Licences for every photograph |

**Unchanged and only linked to:** member sign-in, registration, certificate application and the blog (`signin.php`, `register.php`, `applycertificate.html`, `blog.php` on ampon.org), and the events site (`events.ampon.org`).

## 4. Design

- **Colours:** deep navy `#0B2A3F` (the sky and authority), climate green `#22A06B` (Green Earth) and sunrise amber `#F5A524` (carried over from the old gold, used for calls to action).
- **Fonts (Google Fonts):** *Sora* for headings, *Inter* for body text and *Instrument Serif* italic for highlighted words.
- **Logo mark:** a new SVG (`assets/img/brand/ampon-mark.svg`) based on the official emblem: a cloud, rain, an amber ring and a green leaf for the climate cause. The original emblem is kept at `assets/img/brand/ampon-emblem.png`. If AMPON has a high-resolution or vector version of its official logo, it can replace the mark.
- **Photography:** 13 openly licensed photos from Wikimedia Commons, mostly of Nigeria (Obudu, Kano airport, Azare floods, farmers, students at a weather station, tree planting). Each one is credited on `/credits` as its licence requires. Real AMPON event photos should replace them over time.
- **Footer credit:** "Designed by Techdavez Integrated Systems" links to techdavez.com from every page (`includes/footer.php`).
- **Accessibility:** skip link, keyboard-friendly menus, visible focus outlines, alt text on every image, and motion turned off for visitors who ask their device for reduced motion.

## 5. Content: sources and items to confirm

All organisation facts come from the existing ampon.org: objectives, history, founders, leadership, membership categories, programme descriptions, constitution text, bank details and contacts. New text such as headlines, the climate agenda and partnership options was written for the redesign.

**Please confirm with AMPON before going live:**

1. **National President.** The old home page names *Osarenren Sylvester*, but the old history section names *Ridwan Bashir*. The new site uses Ridwan Bashir.
2. **Climate commitments and partnership options.** These are worded as advocacy and opportunities, not as completed projects. Check they match AMPON's real plans.
3. **Membership numbers** (359 total: 354 professional, 3 associate, 2 corporate, 10 organisations) come from the old site's counters. Update them in `config.php` as membership grows.
4. **Constitution Articles V–X** only had one-line summaries on the old site. The full text can be added to `constitution.php`.
5. **Real form test.** Send one message from `/contact` and confirm it reaches mail2ampon@gmail.com.

## 6. SEO

| Feature | Details |
|---|---|
| Titles and descriptions | Unique on every page and sized so search results don't cut them off (titles 31–62 characters, descriptions 128–151) |
| Headings | Exactly one H1 per page, and no skipped heading levels |
| Canonical URLs | Every page points search engines to its `https://ampon.org/...` address. The 404 page has none |
| Structured data (JSON-LD) | `NGO` (name, logo, address, contacts, social profiles), `WebSite`, `WebPage`, `BreadcrumbList`, `AboutPage`, `ContactPage`, and `FAQPage` on Membership and Partner |
| Social sharing | Open Graph and Twitter tags with a 1200×630 preview image |
| Sitemap | `/sitemap.xml`, generated automatically with last-modified dates |
| robots.txt | Production: allows everything, gives the AdSense crawler full access and lists the sitemap. Staging: blocks everything |
| Clean URLs and redirects | `/about` instead of `about.php`. Old URLs redirect permanently, so existing search rankings carry over: `index.php` → `/`, `about.php` → `/about`, `donations.php` → `/donate`, `termsandcondition.html` → `/privacy` |
| Speed | WebP images in two sizes (800px and 1600px). The main image loads first and the rest load as you scroll. Width and height are set to stop layout shift. CSS and JS are cached for a year |
| Staging protection | Hidden from search engines three ways: a robots meta tag, an `X-Robots-Tag` header and `robots.txt` |
| Security | HTTPS forced, a single `ampon.org` host (www redirects), security headers, and `includes/` blocked from the web |

The audit was run with the site simulating the production domain: every page passed the checks for titles, descriptions, H1s, heading order, alt text, canonicals, structured data and internal links.

## 7. Google AdSense

The old site used AdSense **Auto ads** with publisher ID `ca-pub-4636956940282386`. That setup is kept:

- **Script:** the AdSense script loads in the `<head>` of every page, only on ampon.org (`ADS_ENABLED` in `config.php`). Staging never loads ads, so it can't break AdSense policy.
- **Verification:** the `google-adsense-account` tag is included on production.
- **`ads.txt`:** `/ads.txt` contains the same line as the current live file: `google.com, pub-4636956940282386, DIRECT, f08c47fec0942fa0`.
- **No ads where there's no content:** the 404 page doesn't load the ad script, following Google's policy on screens without publisher content.
- **Privacy policy:** `/privacy` now has the disclosures AdSense requires. It explains that Google and other third parties use cookies to serve ads based on earlier visits, and links to Google Ads Settings, aboutads.info and Google's partner-sites policy. It's linked from every page footer as "Privacy & cookies".
- **Content quality:** AdSense favours sites with original content, clear navigation, a privacy policy and contact details. All of these are present.

**AdSense account actions after go-live (in the AdSense dashboard, no code changes needed):**
- Check that ampon.org still shows as **Ready** under *Sites*.
- Under *Privacy & messaging*, turn on Google's certified consent message (CMP) for EEA, UK and Swiss visitors. Google requires this for showing ads to those visitors.
- Optionally use *Auto ads → Page exclusions* or *Ad load* to keep ads out of the hero areas.

## 8. Forms

Four forms (contact, partner enquiry, donation notice, newsletter) all post to `submit.php`. Each submission is:

- **checked for spam** with a hidden honeypot field, a signed token that rejects bots submitting faster than 3 seconds or more than 2 days after loading, and a limit of 6 submissions per visitor every 10 minutes. The limit uses the real visitor IP behind Cloudflare.
- **validated:** required fields, a valid email address, length limits, and protection against email-header injection.
- **emailed** to `mail2ampon@gmail.com` (`MAIL_TO` in `config.php`) with *Reply-To* set to the visitor's address.
- **logged** to `~/ampon-data/submissions.jsonl`, outside the web root, so nothing is lost if email fails. Newsletter sign-ups also go to `~/ampon-data/newsletter.csv`.

Forms submit in place with JavaScript, and still work without it (the page reloads with a confirmation).

## 9. Editing content

Most facts live in **`public/includes/config.php`**:

| To change… | Edit |
|---|---|
| Phone numbers, emails, address, social links, bank details | `ORG` |
| Membership numbers | `STATS` |
| Leadership names and roles | `LEADERSHIP` |
| Sectors shown on the home page | `SECTORS` |
| Affiliations and logos | `AFFILIATIONS` (logo files go in `assets/img/partners/`) |
| Menu | `NAV` |
| AdSense ID, Search Console verification code | `ADSENSE_CLIENT`, `GOOGLE_SITE_VERIFICATION` |
| Where form emails go | `MAIL_TO` |

Page text is in the matching `public/<page>.php` file. After changing CSS or JS, increase `ASSET_VERSION` so browsers download the new files.

## 10. Project structure

```
public/                       → uploaded to the website's document root
  .htaccess                   clean URLs, redirects, HTTPS, security headers, caching
  index.php … credits.php     the 12 pages, plus 404.php
  submit.php                  form handler
  sitemap.php robots.php manifest.php   served as /sitemap.xml, /robots.txt, /site.webmanifest
  ads.txt                     AdSense authorised sellers file
  includes/
    config.php                organisation facts and settings  ← edit here
    functions.php             helpers: images, icons, forms, page sections
    header.php / footer.php   page head (SEO, structured data, AdSense), menu, footer
    photos.php                photo list with licence details
  assets/css/main.css         the whole design system
  assets/js/main.js           menu, scroll effects, counters, forms (optional extras)
  assets/img/                 photos (WebP), brand files, partner logos
tools/router.php              local preview server
tools/photo-credits.json      source data for photos.php
source-photos/                original full-size photos (not in git)
deploy.sh                     deployment script
```

## 11. Local preview and deployment

```bash
# Preview locally at http://localhost:8080
php -S localhost:8080 -t public tools/router.php

# Deploy to staging
./deploy.sh
```

Push code to the repository with `git push`. Deploying is a separate step (`deploy.sh`).

## 12. Go-live checklist (moving to ampon.org)

The ampon.org document root also holds the **member portal** (`signin.php`, `register.php`, `applycertificate.html`, `blog.php`, `forms/`, `assets/`). The new site sits alongside it:

1. **Back up** the current ampon.org document root and its database.
2. **Check for clashes:** the new `index.php`, `about.php`, `contact.php` and `constitution.php` replace the old ones. If the portal pages use the old `assets/css/style.css` or `assets/vendor/`, keep those folders. `deploy.sh` never deletes files, so they stay unless removed by hand.
3. **Merge `.htaccess`** with any rules the portal already relies on.
4. **Deploy:** `PROD_TARGET=<user>@<host>:<docroot>/ ./deploy.sh production`
5. **Check on the live domain:**
   - `https://ampon.org/robots.txt` allows crawling and lists the sitemap.
   - Page source shows `index, follow` and the `adsbygoogle.js` script.
   - `https://ampon.org/ads.txt` shows the publisher line.
   - Old URLs (`/about.php`, `/donations.php`) redirect.
   - Member sign-in and registration still work.
   - A test message from `/contact` arrives in the inbox.
6. **Cloudflare:** ampon.org is behind Cloudflare, which currently adds its "content signals" comments to robots.txt. That's fine, but purge the Cloudflare cache after deploying.
7. **Google Search Console:** verify ampon.org (DNS, or paste the code into `GOOGLE_SITE_VERIFICATION`), submit `https://ampon.org/sitemap.xml`, and request indexing of the home page.
8. **AdSense:** follow the account actions in section 7.

## 13. Suggested next steps

- Replace the stock photos with real AMPON event, outreach and member photos.
- Supply the official logo in vector format (SVG or AI).
- Add Google Analytics 4 (or a privacy-friendly alternative) to measure visits and form conversions.
- Publish news regularly on the blog: fresh content helps both SEO and AdSense revenue.
- Add an online payment gateway (Paystack or Flutterwave) to the Donate page.
- Publish an annual impact report to support the transparency promises made to partners.
