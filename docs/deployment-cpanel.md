# cPanel deployment

## Connection and paths

The local OpenSSH config at `C:\Users\methu\.ssh\config` defines alias `itm-cpanel`:

- Host: `premium125.web-hosting.com`
- Port: `21098`
- User: `itmcvepp`
- Identity file: `~/.ssh/itm_cpanel`
- Connection: `ssh itm-cpanel`

The key is already authorised and was successfully used on 8 October 2026. Do not put private key contents or passwords in this repository. Keep host-key checking enabled.

Confirmed ITM Business Solutions paths:

- Application: `/home/itmcvepp/laravel-itm`
- Domain web root: `/home/itmcvepp/itmbusinesssolutions.co.zw`
- Domain: `https://itmbusinesssolutions.co.zw`

`public_html` belongs to a different site. The cPanel account hosts several unrelated domains; never deploy this app to the account-wide web root or alter another domain.

Laravel's `public` path now links to the ITM domain web root, so compiled assets and dashboard image uploads use the directory actually served by cPanel. The domain's existing customised `index.php`, `.htaccess` and storage link were preserved.

## Deployed on 31 December 2026: Native Outbound GTM Campaigns Suite, Automated Sequences & 6 Public ICP Landing Pages

Commit `f9909f0` (plus `08fe88c` for the floating bottom-right radial-pulsing WhatsApp CTA) added the full ITM-owned Outbound GTM & ICP Solutions platform:
- **Phase 1 (`/admin/campaigns`):** 6 Zimbabwe ICP target campaigns (`SME Founders`, `Tender SMEs`, `Trading SMEs`, `Professional Services`, `Brand New Ventures`, `NGO & PVO Field Offices`), a Companies & Decision Makers prospect directory with CSV import/export, SSRF-safe public website enrichment, 1-click conversion into ITM Leads, and an Explee-style split-pane **Draft & Send Workbench** preserving all 37 audited Explee prospects and 3 custom email drafts.
- **Phase 2 (Automation & Deliverability):** Editable 3-step Email / WhatsApp Template drip sequences run hourly via `php artisan gtm:send-due`, per-campaign daily send caps, automatic sequence stop on inbound email/WhatsApp reply inside `IngestMessage`, signed 1-click `/outreach/unsubscribe/{token}` links + `List-Unsubscribe` headers, and optional **Dedicated Outbound SMTP** + **Gemini AI Outreach Personalizer** connectors in `/admin/integrations`.
- **Phase 3 (Public SEO/AEO ICP Pages):** `/solutions` hub and 6 dedicated `/solutions/{slug}` landing pages with AEO summaries, matched live-priced ITM services, interactive tools, `Service` + `BreadcrumbList` JSON-LD, and automatic `/sitemap.xml` inclusion.

Before activation, 252 local tests (1,740 assertions), Pint, PHPStan (0 errors), and the Vite production build (`app-DSUk3lAv.css`, `app-Bvy902YP.js`, 0 warnings) passed. Production PHP 8.3.38 linted all 30 staged PHP files, both archives matched their SHA-256 hashes (`/home/itmcvepp/itm-release-f9909f0-20261231`), and a fresh private backup was created at `/home/itmcvepp/itm-deployment-backups/20261231-f9909f0` (`database.sql` 351K, `pre-deploy-files.tar.gz` 3.0M, mode 600). Only `2026_12_31_100000_create_gtm_campaign_tables` migrated; live `.env`, `index.php` and `.htaccess` retained their exact checksums; all live counts were preserved untouched (`6` leads, `5` inbox conversations, `11` inbox messages, `1` user, `30` services) alongside `6` GTM campaigns, `18` sequence steps, `37` prospects, and `3` custom drafts. Live HTTPS verified `200` on `/`, `/solutions`, all 6 `/solutions/*` pages, `/sitemap.xml`, and `app-DSUk3lAv.css`, plus `302` on `/admin/campaigns`.

## Deployed on 23 December 2026: D-U-N-S and digital services

Commit `268af43` added D-U-N-S Number Registration Support, Graphic Design and
Web Development as editable published services and catalogue cards. Digital and
Creative Services is a new category. D-U-N-S copy distinguishes ITM Business
Solutions' quoted assistance from Dun & Bradstreet's free standard request and
states that Dun & Bradstreet issues the number. All three ITM fees remain
quotation based until the owner sets prices in the dashboard.

Local Pint, PHPStan (0 errors), 243 tests (1,660 assertions), Vite build and
Blade compilation passed. Production PHP 8.3.38 linted the staged PHP files,
and the private release archive at
`/home/itmcvepp/itm-release-268af43-20261223` matched its SHA-256 hash. A fresh
private backup was created at
`/home/itmcvepp/itm-deployment-backups/20261223-152017` (database 365,267
bytes; files 39,313,130 bytes). Migration
`2026_12_23_150000_add_duns_and_digital_services` ran as batch 15 without a
content-pack reseed or database reset.

The app left maintenance mode. Live `.env`, domain `index.php` and `.htaccess`
retained their pre-release checksums. The homepage, services list, catalogue,
three service pages, new category, preselected quotation page and sitemap return
HTTP 200; the catalogue now lists 39 offers. Guest `/admin/catalogue` returns
302 to login, and there are no pending migrations.

## Deployed on 23 December 2026: visual services catalogue

Commit `ae3b457` added visual catalogue cards with category and search filters,
optional card descriptions and WebP images, order and visibility controls, a
public `/catalogue` page, and image-backed inbox catalogue selection. The new
migration adds two nullable card fields and populated the previously empty
catalogue from published packages and services. It did not run a content-pack
seeder.

The release was synced with `origin/master` before implementation and pushed to
`codex/consultation-calendar-dashboard`. Local Pint, PHPStan (0 errors), 241
tests (1,620 assertions), the Vite build, route cache and Blade cache passed.
Production PHP 8.3.38 linted the staged PHP files, previewed the migration SQL,
and confirmed GD support. Both release archive SHA-256 hashes matched after
transfer. A private backup is at
`/home/itmcvepp/itm-deployment-backups/20261223-131548` (database 349,591
bytes; files 39,120,650 bytes). The staged release is at
`/home/itmcvepp/itm-release-ae3b457-20261223`.

The migration ran as batch 14, caches rebuilt, and the app left maintenance
mode. Live `.env`, domain `index.php` and `.htaccess` retained their pre-release
hashes. `/`, `/catalogue`, `/services`, `/sitemap.xml`, the compiled CSS and
JavaScript and sampled catalogue images return HTTP 200. The catalogue lists
36 offers. Unauthenticated `/admin/catalogue` and `/admin/inbox` return 302 to
login, uploads are writable, and there are no pending migrations.
Desktop and mobile browser captures showed all 36 cards with no horizontal
overflow. A follow-up stylesheet build improves the consultation button's
contrast on the dark catalogue hero and aligns both hero buttons on mobile.

## Deployed on 23 December 2026: WhatsApp Template Messaging & 24h-Window Inbox Reopen

Commit `d352f12` added Meta-approved WhatsApp message template sending (`type: "template"`), Meta Graph API template syncing (via optional `whatsapp_waba_id` in `/admin/integrations`), automatic composer switching to the **WhatsApp template** tab when a WhatsApp thread’s 24-hour customer service window expires, a **Compose → WhatsApp Template** tab to initiate new outbound WhatsApp chats, and a 1-click **Follow up via Email** fallback on expired Messenger/Instagram threads.

Before activation, 240 local tests (1,598 assertions), Pint, PHPStan (0 errors), and the Vite production build (`app-Dp54_2FT.css`, `app-Bvy902YP.js`, 0 warnings) passed. Production PHP 8.3.38 linted all staged PHP files, both archives matched their SHA-256 hashes (`/home/itmcvepp/itm-release-d352f12-20261223`), and a fresh private backup was created at `/home/itmcvepp/itm-deployment-backups/20261223-d352f12` (`database.sql` 338K, `pre-deploy-files.tar.gz` 3.0M, mode 600). Only `2026_12_23_140000_create_whatsapp_templates_table` migrated (seeding `hello_world` idempotently); live `.env`, `index.php` and `.htaccess` retained their exact checksums, caches rebuilt cleanly, and live HTTPS verified `200` on `/` and new Vite assets plus `302` on `/admin/inbox`.

## Deployed on 23 December 2026: Admin Tools Manager, ZIMRA/NSSA/VAT rates editor & mobile UI fixes

Commit `d9bae84` (built on merged `master` `8ff5fc6` combining `codex/mobile-ui-fixes` and `codex/consultation-calendar-dashboard`) added database-backed management for all 10 interactive website tools under **Content CMS → Tools** (`/admin/tools`), a live **ZIMRA PAYE, NSSA & VAT Rates** editor (`/admin/tools/tax-rates`), editable Cost Estimator statutory notes and turnarounds, dynamic homepage featured tools, and the mobile service-card / quote package pre-selection fixes.

Before activation, 235 local tests (1,578 assertions), Pint, PHPStan (0 errors) and the Vite production build (`app-CGMemuIL.css`, `app-Bvy902YP.js`, 0 warnings) passed. Production PHP 8.3.38 syntax-checked every staged PHP file, and both release archives matched their SHA-256 hashes after transfer (`app-d9bae84.tar.gz` and `build-d9bae84.tar.gz` in `/home/itmcvepp/itm-release-d9bae84-20261223`). A fresh private backup was created at `/home/itmcvepp/itm-deployment-backups/20261223-d9bae84` (`database.sql` 309K and `pre-deploy-files.tar.gz` 3.6M, mode 600).

Only the new `2026_12_23_120000_create_tools_table` migration ran (batch 12, seeding the 10 interactive tools idempotently); no content-pack reseed or database reset ran. Live `.env`, customised domain `index.php` and `.htaccess` retained their exact pre-deployment SHA-256 checksums, and Laravel config, route and Blade caches rebuilt cleanly. Post-deployment checks confirmed `env=production`, `debug=false`, 10 published tools, 27 services, 9 packages, 6 leads, 1 user, HTTP 200 across `/`, `/services`, `/request-a-quotation`, `/tools`, `/tools/company-registration-cost-calculator`, `/tools/zimra-paye-nssa-calculator`, `/sitemap.xml` and compiled Vite assets, and HTTP 302 auth guards on `/admin/tools` and `/admin/tools/tax-rates`.

## Deployed on 23 December 2026: downloadable and device-shareable A4 PDFs

Commit `0c973ae` added protected PDF downloads for saved quotations, invoices,
receipts and online client quotations. The document print page preloads the
actual PDF file for the device's native share menu, with a download fallback.
The three PDF layouts use a dedicated CSS-compatible A4 view. No external
document or messaging service is required. The release added Dompdf 3.1.6 and
updated CommonMark to 2.11.1, resolving the pre-existing Composer advisory.

Before activation, 228 local tests (1,519 assertions), Pint, PHPStan, route
cache, Blade compilation and Composer audit passed. All three sample invoice
PDFs rendered to one A4 page and were visually checked. The isolated staging
copy installed the exact lockfile on production PHP 8.3.38, passed Composer
platform checks, compiled routes/views and generated a synthetic PDF. The
first stage copy omitted a nested `public` component directory because of an
over-broad rsync exclude; it was corrected and all stage checks reran before
activation. The fresh private database and full-file backup is at
`/home/itmcvepp/itm-deployment-backups/20261223-083216`. The archive,
isolated app and previous vendor rollback copy are at
`/home/itmcvepp/itm-release-0c973ae-20261223`.

The live app and vendor dependencies switched together; caches rebuilt and
the app left maintenance mode. No migration, seeder or database reset ran.
Live `.env`, customised `index.php` and `.htaccess` retained their checksums.
HTTPS `/` and `/packages` returned 200; guest admin document and PDF routes
returned 302. Both PDF routes are registered, production platform requirements
pass, a synthetic PDF rendered from the live app, and no migrations are pending.
Native share-sheet behavior depends on the user's device and installed apps;
it has not been tested on a physical phone.

## Deployed on 23 December 2026: accepted online quotation invoicing

Commit `5eea774` links an accepted online client quotation to one customer
invoice. The admin must first link the enquiry to a customer; the invoice then
uses the accepted first-year total, scope, renewal note and A4 layout. The
existing payment and receipt workflow handles the resulting invoice.

Before activation, 228 local tests (1,505 assertions), Pint, PHPStan, route
cache and Blade compilation passed. Production PHP 8.3.38 linted all nine
changed production files. The staged archive hash matched, and MySQL previewed
the nullable `client_quote_id`, foreign key and unique index. A fresh private
database and full-file backup is at
`/home/itmcvepp/itm-deployment-backups/20261223-074111`; the release and
code rollback copy are at `/home/itmcvepp/itm-release-5eea774-20261223`.

The migration completed, caches rebuilt, and the app left maintenance mode.
No seeder or database reset ran. Live `.env`, customised `index.php` and
`.htaccess` retained their checksums. HTTPS `/` and `/packages` returned 200;
guest lead, customer and document routes returned 302. The new invoice route
is registered, the deployed controller hash matches the committed file, and
there are no pending migrations. An authenticated production walkthrough was
not performed on live customer data.

## Deployed on 23 December 2026: document workflow checks and fixes

Commit `41bf498` lets staff turn a current manual quotation into one invoice,
preserving its amounts, line items, customer snapshot, terms and A4 layout.
Staff can save a different A4 layout, see invoice balances in the customer
record, and record partial or full payments as receipts. Expired quotations
cannot be converted; a second invoice from the same quotation is blocked.
Validation errors retain entered document and receipt form values.

Before activation, 227 local tests (1,485 assertions), Pint, PHPStan, route
cache and Blade compilation passed. Production PHP 8.3.38 linted all seven
changed production files. The release archive hash matched after transfer;
the MySQL migration preview showed only a nullable quotation link, its foreign
key and unique index. A fresh private database and full-file backup is at
`/home/itmcvepp/itm-deployment-backups/20261223-073016`; the release and
code rollback copy are at `/home/itmcvepp/itm-release-41bf498-20261222`.

The migration completed, caches rebuilt and the app left maintenance mode.
No seeder or database reset ran. Live `.env`, customised `index.php` and
`.htaccess` retained their checksums. HTTPS `/` and `/packages` returned 200;
guest document, template gallery and customer routes returned 302. The new
conversion and layout routes are registered, the deployed controller hash
matches the committed file, and there are no pending migrations. An
authenticated production walkthrough was not performed on live customer data.

## Deployed on 22 December 2026: selectable A4 document layouts

Commit `672af3e` added Classic, Executive and Editorial layouts for quotations,
invoices and receipts, plus admin previews and per-document layout selection.
The local suite passed 226 tests (1,457 assertions), PHPStan and Pint passed,
and the production frontend build completed. Sample invoices in all three
layouts rendered as single-page A4 PDFs in headless Chrome.

The release was staged and checked against production PHP 8.3.38 with Composer
platform checks and Laravel route/view cache compilation. A staging copy first
hit the cPanel account quota; two redundant staging vendor copies from prior
releases were removed after verifying their full backup archives remained.
The successful release used a fresh private database and full-file backup at
`/home/itmcvepp/itm-deployment-backups/20261222-672af3e` and staging at
`/home/itmcvepp/itm-release-672af3e-20261222`.

The migration added `layout` to business documents and `print_layout` to online
client quotes, both defaulting to Classic. No seeder or database reset ran. The
live `.env`, customised domain `index.php` and `.htaccess` retained their original
checksums. HTTPS checks returned 200 for `/`, `/packages` and the new CSS asset;
guest admin gallery, documents and customers routes returned 302. The app is out
of maintenance mode with no pending migrations. An authenticated walkthrough on
live customer data has not been performed.

## Deployed on 22 December 2026: ITM customers and A4 business documents

Commits `f15d237` and `b2203ae` added an admin Customers area linked to leads,
numbered A4 quotations, invoices and receipts, a print view for existing online
quotations, and editable issuer details under Settings. A receipt requires a
confirmed payment, cannot exceed the remaining invoice balance and cannot reuse
the same payment reference on one invoice. No customer records were fabricated
from existing enquiries; staff link leads explicitly.

Before activation, the local suite passed 225 tests, PHPStan reported zero errors,
Pint passed and the Vite build completed. A sample invoice rendered to one A4
PDF page. Both releases passed Composer platform checks on production PHP 8.3.38,
route and Blade cache compilation, archive hash verification and a read-only
migration preview. Each had a separate private database and full-file backup:
`/home/itmcvepp/itm-deployment-backups/20261222-f15d237` and
`/home/itmcvepp/itm-deployment-backups/20261222-b2203ae`. Release files are in
the correspondingly named `/home/itmcvepp/itm-release-*` directories.

The customer/document tables, nullable lead customer link and unique invoice
payment-reference index migrated successfully. No content seeder or database reset
ran. Live `.env`, customised `index.php` and `.htaccess` retained their original
checksums. HTTPS checks returned 200 for `/`, `/packages`, `/consultations` and
the new CSS asset; guest `/admin/customers`, `/admin/documents` and business
document routes returned 302. Production is out of maintenance mode with no
pending migrations. An authenticated browser walkthrough of the new admin forms
has not been performed on live customer data.

## Deployed on 22 December 2026: packages, booking calendar, catalogue and inbox updates

Commit `7b45e29` and its four preceding branch commits were deployed from
`codex/consultation-calendar-dashboard` over the confirmed `master` baseline.
The release added the featured Pvt Ltd package panel, published-price comparison,
consultation calls to action and calendar, admin dashboard activity, catalogue
management and inbox attachment and compose updates. Before activation, 222 local
tests passed and the Vite build completed. The staged nine production Composer
updates passed platform checks on the host's PHP 8.3.38; route and Blade caches
compiled. The application and asset archives matched their SHA-256 hashes after
transfer.

A fresh private backup is at
`/home/itmcvepp/itm-deployment-backups/20261222-7b45e29` (database dump and full
application/web-root archive). Release files are at
`/home/itmcvepp/itm-release-7b45e29-20261222`. The new catalogue and inbox
attachments migration ran once; no content seed or database reset ran. The live
`.env`, customised domain `index.php` and `.htaccess` retained their exact
pre-deployment SHA-256 hashes.

Post-deployment HTTPS checks returned 200 for `/`, `/packages`, `/consultations`,
`/request-a-quotation` and the manifest's CSS and JavaScript assets. The package
page contains the new spotlight panel and US$1,450, US$1,260 and US$150 prices.
Guest `/admin` and `/admin/catalogue` requests returned 302; the app reports
production mode, debugging off, maintenance off and no pending migrations.

## Deployed on 17 December 2026: Core Web Vitals optimization & 8 confirmed UI component redesigns

Commits `9c0e0b1`, `cc8a8d0`, and `43e02fc` deployed:
- **Core Web Vitals & caching (`9c0e0b1`, `cc8a8d0`):** Safe anonymous LiteSpeed Enterprise page caching (`CachePublicResponses` middleware + `.htaccess` `CacheLookup on` with session/remember-me cookie bypass and `X-LiteSpeed-Purge: *` on admin saves), immutable asset caching for Vite `/build/assets/*`, WOFF2-only Inter font delivery (eliminating 93 KB of duplicate `.woff` downloads and font-swap CLS), `font-display: swap` on Phosphor icon fonts, resized `itm-logo.webp` (`1,772 B` vs `55,926 B` PNG), and unblocked above-the-fold hero heading paint. Live Chrome DevTools traces confirmed homepage LCP dropped `1,531 ms → 904 ms` (`−41%`) and Cost Calculator LCP dropped `4,071 ms → 960 ms` (`−76.4%`, `19–20 ms` warm TTFB) with `CLS 0.00`, `0` `.woff` duplicates, and `0` `FontDisplay` warnings.
- **8 confirmed UI component redesigns (`43e02fc`):** Reusable Blade components for the dark Process Assurance Strip, Immersive Category Cards, Editorial Guided Recommendation Panel, Premium Dark Tool Cards, Separated-Fee Guided Split Banner, Clear-Comparison Consultation Cards, Refined Masked-Icon Dashboard Metrics (Admin, Client & Consultant), and Immersive Service Cards (`/` Popular Services, `/services`, and `/services/category/*`), verified across Desktop Light, Desktop Dark, Tablet (`768×1024`), and Mobile (`375×812`).

Before deployment, local Pint, PHPStan (0 errors), 211 PHPUnit tests (1,292 assertions), and Vite build (`app-B-opOEj1.css`, `app-Ta7QbI0v.js`) passed. Fresh private pre-deployment backups were created at `/home/itmcvepp/itm-deployment-backups/20261217-cwv` and `/home/itmcvepp/itm-deployment-backups/20261217-redesign`. Release archives were staged in `/home/itmcvepp/itm-release-9c0e0b1-20261217` and `/home/itmcvepp/itm-release-43e02fc-20261217` with bit-for-bit SHA-256 verification. No database migrations or seeders ran; live `.env` and domain `index.php` retained their exact SHA-256 checksums. Post-deployment HTTPS verification confirmed HTTP `200` on `/`, `/services`, `/services/category/company-registration`, `/tools`, `/consultations`, and compiled assets (`app-B-opOEj1.css`, `app-Ta7QbI0v.js`), `x-litespeed-cache: hit` on anonymous requests, session-cookie bypass (`no-cache, private`), and all redesigned component markers live.

## Deployed on 16 December 2026: SEO/AEO tools suite, Integrations Hub, workspace polish & 3-pane Shared Inbox

Commit `480860c` deployed the complete Waves 0–5 SEO/AEO & interactive tools release (10 vanilla-ESM Zimbabwe calculators/checklists under `/tools`, legacy WordPress `/?page_id=*` → `/contact` `301` redirect, `St Barbara House` address correction, `ProfessionalService` + `Offer` + `HowTo` JSON-LD, AI crawler `robots.txt` rules, 7 new secretarial/diaspora service pages + AEO quick facts across all 27 services, `/zimbabwe-statutory-fees-guide`, upgraded comparison guides + 2 new articles, context-aware WhatsApp links, and quote pre-fill), the AES-256 encrypted **Connections & Integrations Hub** (`/admin/integrations`), the redesigned **3-Pane Shared Team Inbox** (`/admin/inbox`, `/admin/inbox/{id}` with slim `72px` admin rail, queue tabs, circular channel pills, live 24h Meta reply window pill, unified tabbed Reply/Internal Note composer with Quick Replies, and Contact/Lead Inspector), and the unified workspace/admin UI polish (`/admin`, `/dashboard`, `/settings/*`).

Before deployment, local Pint, PHPStan (0 errors), 210 PHPUnit tests (1,275 assertions), 12 Node JS tests, Vite build (`app-cgRqEnjS.css`, `app-Ta7QbI0v.js`), and live Chrome E2E verification across Desktop Light, Desktop Dark, and Mobile (`375×812`) passed. A fresh private backup was created at `/home/itmcvepp/itm-deployment-backups/20261216-152357` (`database.sql` 217K; `files.tar.gz` 34M). Release archives were staged in `/home/itmcvepp/itm-release-480860c-20261216` (`app.tar.gz` SHA-256 `d596760b...c14a`, `public-assets.tar.gz` SHA-256 `80383b23...732`) with bit-for-bit hash verification before extraction. All 6 new pending migrations ran cleanly with no content-pack reseed; no Composer dependencies changed.

Live `.env`, customised domain `index.php`, and root `.htaccess` retained their exact original SHA-256 checksums, `public` still symlinks to `/home/itmcvepp/itmbusinesssolutions.co.zw`, and `images/uploads` remains writable. Post-deployment HTTPS checks confirmed HTTP `200` across `/`, `/services`, `/services/company-name-search`, `/services/foreign-and-diaspora-company-registration`, `/packages`, `/tools` and key calculators, `/zimbabwe-statutory-fees-guide`, `/articles/corporate-bank-account-guide-zimbabwe`, `/contact`, `/request-a-quotation`, `/sitemap.xml`, `/robots.txt`, `/login`, and new compiled assets (`app-cgRqEnjS.css`, `app-Ta7QbI0v.js`); HTTP `301` on `/?page_id=501` → `/contact`; HTTP `302` auth guards on `/admin`, `/admin/integrations`, and `/admin/inbox`; all 5 HTTP security headers over HTTPS; `env=production`, `debug=false`; and preserved/upgraded live records (1 user, 6 leads, 27 services, 7 categories, 12 pages, 16 articles, 11 settings, 9 packages, 115 FAQs, `contact.address` corrected to `St Barbara House`).

## Deployed on 15 December 2026: security hardening, reconciled prices, UI & split auth forms

Commit `7e928cc` (merged to `master`) deployed the flagship Pvt Ltd packages, client compliance/quotes/consultations, omnichannel staff inbox, document templates, security hardening (patched Composer dependencies with 0 advisories, SafeMarkdown XSS stripping, safe `cta_url` validation, global HTTP security headers, private `no-store` caching, GD image re-encoding + `images/uploads/.htaccess`, explicit User role assignment, LIKE wildcard escaping, webhook & rate-limit hardening), reconciled cheapest service prices across all 20 services plus the US$200 Company Registration + Tax Clearance package, navbar/dark-mode/process-layout fixes, redesigned footer, and split-card auth and public forms.

Before deployment, local Pint, PHPStan (0 errors), 184 PHPUnit tests (943 assertions), and Vite build passed. A fresh private backup was created at `/home/itmcvepp/itm-deployment-backups/20261215-164225` (`database.sql` 232,728 bytes; `files.tar.gz` 34,362,645 bytes). Release archives were staged in `/home/itmcvepp/itm-release-7e928cc-20261215` with verified SHA-256 hashes, and production dependencies (`--no-dev`) were installed and platform-checked on PHP 8.3.37 in staging before switching the live app. All 10 pending migrations ran cleanly with no content-pack reseed.

Live `.env`, customised domain `index.php`, and root `.htaccess` retained their original SHA-256 checksums, and `images/uploads/.htaccess` was installed. Post-deployment verification confirmed HTTP 200 on `/`, `/services`, `/packages`, `/consultations`, `/track`, `/request-a-quotation`, `/contact`, `/privacy`, `/terms`, `/login`, `/register`, `/sitemap.xml`, and new compiled assets (`app-bChi-G0h.css`, `app-Cv6azpMg.js`), HTTP 302 on `/admin`, all five HTTP security headers including HSTS over HTTPS, `production: true`, `debug: false`, writable uploads, and preserved live records (1 user, 6 leads, 11 pages, 14 articles including the new walkthrough, 7 settings).

## Deployed on 22 October 2026: full process background

Commit `e7fc229` moves the scroll-linked frame sequence behind the whole “How it works” section, with a navy overlay for text contrast and a canvas limited to the source image's resolution. The editable process image remains the still-image fallback. The frontend build, eight focused tests (35 assertions) and Pint passed. A private backup was created at `/home/itmcvepp/itm-deployment-backups/20261022-163214`. The staged archive is `/home/itmcvepp/itm-release-e7fc229-20261022/release.tar.gz`, with its SHA-256 verified before deployment. No migration or seeder was run. The live homepage, CSS and JavaScript returned 200; the compiled CSS positions the sequence across the section; production remained out of maintenance mode and record counts stayed unchanged. A refreshed screenshot is pending for visual confirmation.

## Deployed on 22 October 2026: process layout correction

The first full-page screenshot exposed a CSS selector that placed the new frame wrapper in the left process column and pushed the heading and steps below it. Commit `cf06b49` limits that selector to the introductory text so the frame wrapper can occupy the right column. The frontend build and eight focused tests (34 assertions) passed. A fresh private backup was made at `/home/itmcvepp/itm-deployment-backups/20261022-162604`; the three-file release is `/home/itmcvepp/itm-release-cf06b49-20261022/release.tar.gz` and its SHA-256 was verified before extraction. No migration or seeder was run. The homepage and corrected stylesheet returned 200, the stylesheet contains the selector fix, the app is out of maintenance mode, and record counts remain unchanged. A post-fix screenshot has been requested for visual confirmation.

## Deployed on 22 October 2026: scroll timing correction

Commit `2300b25` measures frame progress against the image viewport instead of the entire process section, allowing the sequence to start at its first frame on phones. The frontend build and eight focused tests (34 assertions) passed. A fresh private backup was made at `/home/itmcvepp/itm-deployment-backups/20261022-162155`, and the three-file release was staged at `/home/itmcvepp/itm-release-2300b25-20261022/release.tar.gz` with a verified SHA-256. No migration or seeder was run. The homepage and new JavaScript asset returned 200 after deployment; production remained out of maintenance mode and record counts stayed unchanged. Visual browser verification is still pending because the browser connection was unavailable.

## Deployed on 22 October 2026: scroll sequence

Commit `f65dc22` added the scroll-linked frame sequence to the homepage process section. The existing editable process image remains the still-image fallback. The release changed only the homepage view, its CSS and JavaScript source, one feature test, and compiled assets. It ran no migrations or seeders and did not replace `.env`, uploads or live records.

Before deployment, 151 local tests (617 assertions) and the frontend build passed. A fresh private backup was created at `/home/itmcvepp/itm-deployment-backups/20261022-161409`. The staged archive is `/home/itmcvepp/itm-release-f65dc22-20261022/release.tar.gz`; its SHA-256 was verified before extraction. The application and web root were checked before the update, then Laravel caches were rebuilt and maintenance mode was disabled.

After deployment, the HTTPS homepage returned 200 with the sequence marker and new asset references. The compiled CSS and JavaScript and frames 001 and 160 each returned 200. Production remains in non-debug mode, and the counts remain 1 user, 3 leads, 11 pages, 13 articles and 7 settings. A visual browser check of the scrolling animation has not yet been performed.

## Deployed on 22 October 2026

The release brought the GitHub code through `83a72bb` to the ITM domain. It included
the marketing-consent and lead-response features, the public editorial repairs, and
the compiled frontend assets. A fresh private backup was created at
`/home/itmcvepp/itm-deployment-backups/20261022-154246` before the site changed.
The private release staging directory is
`/home/itmcvepp/itm-release-83a72bb-20261022`.

Local verification passed 150 tests (613 assertions) and the frontend build. The
three release archives matched their SHA-256 hashes after transfer. The first
migration attempt stopped because MySQL rejected an automatically generated index
name longer than its identifier limit. The two partial marketing tables were
confirmed empty, removed, and recreated by the corrected migration with an
explicit shorter index name. All four new migrations are recorded as run. The
site was then brought out of maintenance mode.

No content-pack reseed or database reset was run. The live `.env`, customised
domain `index.php` and `.htaccess` retained their original checksums. The app's
`public` symlink still points to the dedicated ITM web root, and uploads remain
writable. Post-deployment checks returned 200 for the homepage, contact, legal,
service category, article, sitemap, login, images, CSS and JavaScript; guest
`/admin` redirected to login. The editorial prompts and generic article
descriptions targeted by the migration were absent from the live CMS. Counts
remained 1 user, 3 leads, 11 pages, 13 articles and 7 settings.

The staged application archive predates the one-line migration index fix. Do not
rerun that archive or its deployment script; build a fresh release from GitHub for
any future deployment.

## Deployed on 8 October 2026

The release included the public redesign and generated WebP assets, contact form/settings integration, dashboard image management, sidebar visibility fixes, full business-name wording, legal pages and SEO improvements.

Before deployment:

- Local verification: 130 tests passed, PHPStan passed, Pint passed, frontend build passed.
- Confirmed remote PHP 8.3.35, Laravel 13.32.0, MySQL, production mode and debugging disabled.
- Created private database and file backups before modifying the application.
- Compared transferred archive hashes with local SHA-256 hashes.

Deployment preserved `.env`, the existing server dependencies, client records, live uploads and contact settings. No full content-pack seed or database reset was run. Pending migrations were checked; none remained. Only legal pages and the new SEO guide/home metadata were imported, with business-name expansion in existing client-facing CMS copy. Configuration, route and view caches were rebuilt, and a queue restart signal was sent. This does not prove that a queue worker is continuously running; verify hosting cron/worker configuration separately.

Post-deployment checks:

- Homepage, contact, privacy, terms, registration/compliance categories, guide, sitemap and login returned 200.
- Admin returned 302 to login for a guest.
- CSS, JavaScript and both registration image variants returned 200.
- Canonical URLs point to the HTTPS production origin; public content is not noindex.
- The image upload directory is writable and resolves inside the served web root.
- Users remained 1, leads remained 0, pages remained 11 and settings remained 7. Articles increased from 12 to 13 for the new guide.

No authenticated dashboard upload or end-to-end email submission was performed against production. Browser visual checks were unavailable.

## Backup and rollback

Private backup directory:

`/home/itmcvepp/itm-deployment-backups/20261008-153232`

- `database.sql`: pre-deployment MySQL dump.
- `files.tar.gz`: pre-deployment Laravel application and ITM web root, including configuration and uploads.

Release staging directory: `/home/itmcvepp/itm-release-20261008-153232`.

These files must remain outside all served web roots. They contain sensitive data; do not publish or commit them. The original separate app public directory also remains at `/home/itmcvepp/laravel-itm/public-before-20261008-153232`.

The scripts in `tools/deployment/` record this specific deployment and use fixed confirmed paths. Prepare a fresh release, fresh backups and a reviewed plan for each subsequent deployment. Install from the release's committed `composer.lock` using `composer install --no-dev --prefer-dist --optimize-autoloader`, then run `composer check-platform-reqs --no-dev` in the staging directory with the host's PHP binary.

For rollback, first determine whether live data has changed since this backup. Restore only the required code/assets for a code failure, preserve the current `.env` and uploads, account for the public-directory symlink, and rebuild caches. Restoring the database requires explicit approval and a fresh current backup because it could discard new users, enquiries or dashboard edits. Test the restored site before ending maintenance mode.

Google Search Console verification, sitemap submission, field performance measurement and legal review remain separate owner tasks. Deployment does not guarantee search rankings.
