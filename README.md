# Pagezo Build

Everything you need is in this one file: run it on your computer (Windows + XAMPP), put it on production (shared cPanel + Cloudflare), and fix or add things later.

**Status: Phase 1 of 7 is complete (1A accounts and admin, 1B billing, 1C marketing site and media).** Section 1 is the 1A list; section 10 onward covers everything added after it. Each phase is delivered as one zip with only the files it created or changed. Unzip it over your project and say yes to overwrite.

---

## 1. What Phase 1A contains

Done:
- Host handling: marketing site and user dashboard on `PAGEZO_DOMAINS`, admin on `PAGEZO_ADMIN_HOST`, free subdomains `{slug}.domain`, custom domains. All from `.env`.
- Real visitor IP behind Cloudflare.
- Users: register, log in, log out, email confirmation, password reset, profile, Google sign-in, suspension with a reason.
- Admins: own table, own guard, own log-in page, own cookie, 2FA (authenticator app) required, 8 recovery codes, lock-out after 5 wrong tries, optional IP allow-list, invite by email (single-use, 72 hours), suspend, force log-out, reset 2FA.
- Roles and permissions matrix (46 permissions, 5 default roles). Super Admin cannot be changed by others and the last one is protected.
- Audit log (who, what, when, IP, before and after) with search, filters and CSV.
- Customers list and detail (search, filters, sort, CSV, suspend and reactivate with email).
- Dashboard shell for users and admins (same layout and stylesheet), light, dark and system themes, Pagezo colours and fonts.
- Brevo email over HTTPS (no SMTP), queued emails.
- SQL file equal to the migrations and seeders: `database/sql/phase-1a.sql`.
- Tests: `tests/`.

Added later in Phase 1 (this zip, see section 10 onward):
- **1B:** plans, limits, Feature Manager, coupons, Bachs.io billing and webhooks, reminders, tracking (Meta, TikTok, X), legal pages, cookie banner.
- **1C:** the marketing site (home, pricing, features, templates, blog, careers, contact, help, log-in and register in the screenshot style), logo, favicon and media manager on R2, robots.txt, sitemap.xml, llms.txt and structured data for AI crawlers, getting-started checklist, help articles.

Things I did differently from the spec, on purpose:
- **Roles and permissions use our own small tables, not spatie/laravel-permission.** Spatie's tables use number IDs, and your spec needs UUIDs everywhere. Same behaviour, less to go wrong.
- The kit zip you sent is already compiled (no Sass, no Handlebars). So it is themed with CSS variables in `public/dashboard/css/pagezo-theme.css`, and the icons are an inline SVG component (`<x-icon name="user" />`), not the kit's icon script.
- The weekly Cloudflare IP job only **warns** you when Cloudflare adds a range. It does not rewrite your config.

Not tested by me: I could not run Composer or Laravel where I wrote this. Every PHP file passes a syntax check and the Blade files were checked for balance, but nothing has been booted. Run `php artisan test` first (section 3, step 10) and send me any failure.

---

## 2. Before you start

You need: XAMPP with PHP 8.2 or newer, Composer, MySQL (phpMyAdmin is fine), and for production a cPanel host, Cloudflare for pagezo.app, a Brevo account.

All Windows commands below are for **Command Prompt**. `\` paths are Windows. Production commands are for the cPanel Terminal or SSH if you have it. If you do not, use the SQL file (section 5).

---

## 3. Run it on your computer (Windows, XAMPP, pagezo.test)

1. Make the Laravel project (one time):
   ```
   cd C:\xampp\htdocs
   composer create-project laravel/laravel pagezo
   cd pagezo
   composer require laravel/socialite pragmarx/google2fa bacon/bacon-qr-code aws/aws-sdk-php barryvdh/laravel-dompdf
   ```
2. Unzip `pagezo-phase-1a.zip` into `C:\xampp\htdocs\pagezo` and choose **Replace** for every file it asks about.
3. Delete the two sample tests that Laravel made, they do not fit this project:
   ```
   del tests\Feature\ExampleTest.php
   del tests\Unit\ExampleTest.php
   ```
4. Create the database in phpMyAdmin: name `pagezo`, collation `utf8mb4_unicode_ci`.
5. Copy `.env.example` to `.env`, then change these lines:
   ```
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://pagezo.test
   PAGEZO_DOMAINS=pagezo.test
   PAGEZO_ADMIN_HOST=admin.pagezo.test
   PAGEZO_SCHEME=http
   LOG_LEVEL=debug
   DB_USERNAME=root
   DB_PASSWORD=
   QUEUE_CONNECTION=sync
   MAIL_MAILER=log
   GOOGLE_REDIRECT_URI=http://pagezo.test/auth/google/callback
   ```
6. Set up the key and database:
   ```
   php artisan key:generate
   php artisan migrate --seed
   ```
7. Make Apache answer to `pagezo.test` and every subdomain. Open `C:\xampp\apache\conf\extra\httpd-vhosts.conf` and add at the bottom:
   ```
   <VirtualHost *:80>
       ServerName pagezo.test
       ServerAlias *.pagezo.test
       DocumentRoot "C:/xampp/htdocs/pagezo/public"
       <Directory "C:/xampp/htdocs/pagezo/public">
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```
   Then restart Apache in the XAMPP panel.
8. Point the names at your computer. The Windows hosts file has no wildcard, so pick one:
   - **Simple:** open Notepad **as Administrator**, open `C:\Windows\System32\drivers\etc\hosts`, add one line per name you use, then run `ipconfig /flushdns`:
     ```
     127.0.0.1 pagezo.test
     127.0.0.1 admin.pagezo.test
     127.0.0.1 demo.pagezo.test
     ```
   - **Every subdomain at once:** install the free Acrylic DNS Proxy, add the line `127.0.0.1 *.pagezo.test` to its hosts file, set your network adapter's DNS to `127.0.0.1`, restart Acrylic, run `ipconfig /flushdns`.
9. Make your first Super Admin:
   ```
   php artisan pagezo:make-super-admin you@example.com "Your Name"
   ```
   It prints a link. Open it, choose a password, scan the QR code with an authenticator app, type the code, and **save the 8 recovery codes**. Then log in at `http://admin.pagezo.test/login`.
10. Run the tests:
    ```
    php artisan test
    ```
11. Open `http://pagezo.test/register` to try the customer side. With `MAIL_MAILER=log`, the confirmation email is in `storage\logs\laravel.log`: copy the link from there.

If you set `QUEUE_CONNECTION=database` locally instead of `sync`, run `php artisan queue:work --queue=default,newsletters` in a second window.

---

## 4. Put it on production (shared cPanel + Cloudflare)

**Hosting on Pxxl? Skip this section and follow section 20.**

Assumed: your host runs a current PHP and lets you make a wildcard subdomain. Build on your computer first. **The server never needs Node or npm**: the dashboard CSS and JS are already compiled and inside `public/dashboard`.

### 4.1 Cloudflare and the wildcard subdomain (how free subdomains work)

You do not add each customer subdomain to cPanel. Two entries cover all of them, and the app reads the name from the address:

1. **Cloudflare, DNS tab:** add `A  *  your-server-IP`, orange cloud on (proxied). Keep your normal `A  @` and `A  admin` records too.
2. **cPanel, Domains (or Subdomains):** create a subdomain named `*` on pagezo.app, with the **same document root** as the main site (`public_html`, or `pagezo/public` if you can change it).
3. The app (`routes/web.php`, `app/Support/Hosts.php`) checks the address: admin host, then your platform domain, then anything else. `mysite.pagezo.app` is treated as the site with slug `mysite`. In Phase 1A it shows "This website is not available". Phase 2 shows the real site there.
4. **SSL:** Cloudflare's own certificate covers `pagezo.app` and `*.pagezo.app` (one level). Set Cloudflare SSL/TLS mode to **Full (strict)**, and install a free **Cloudflare Origin Certificate** for `pagezo.app` and `*.pagezo.app` in cPanel, SSL/TLS. cPanel's AutoSSL cannot make wildcard certificates.

Only **customers' own domains** (Phase 2) get added to cPanel or Cloudflare for SaaS.

### 4.2 Put the files on the server

1. cPanel, **MultiPHP Manager**: pick the newest PHP. **Select PHP Version**: turn on `bcmath, ctype, curl, dom, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, tokenizer, xml, zip`.
2. cPanel, **MySQL Databases**: make a database and a user, add the user to the database with all privileges.
3. On your computer, run `composer install --no-dev --optimize-autoloader` in the project, then zip the whole project folder **without** `node_modules` and `.env`. Upload it with File Manager to `/home/CPANELUSER/pagezo` and extract. (Folder layout is below.)
4. Copy the **contents** of `pagezo/public` into `public_html`. (If your host lets you change the document root to `pagezo/public`, do that instead and skip this.)
5. If you did step 4, open `public_html/index.php` and change two lines:
   ```php
   require __DIR__.'/../pagezo/vendor/autoload.php';
   $app = require_once __DIR__.'/../pagezo/bootstrap/app.php';
   ```
   (and the maintenance line near the top: `__DIR__.'/../pagezo/storage/framework/maintenance.php'`).
6. In `/home/CPANELUSER/pagezo`, create `.env` from `.env.example` with your real values: `APP_ENV=production`, `APP_DEBUG=false`, your `APP_URL`, the three domain lines, the database, `BREVO_API_KEY`, the Google keys. Generate `APP_KEY` on your computer with `php artisan key:generate --show` and paste it.
7. Make `storage` and `bootstrap/cache` writable (permission 775).
8. Create the tables, **either way, not both**:
   - Terminal: `cd ~/pagezo && php artisan migrate --force --seed`
   - No terminal: in phpMyAdmin, select your database, Import, choose `database/sql/phase-1a.sql`.

   Folder layout when done:
   ```
   /home/CPANELUSER/pagezo/        app, bootstrap, config, database, resources, routes, storage, vendor, .env ...
   /home/CPANELUSER/public_html/   index.php, .htaccess, css, dashboard, fonts
   ```

### 4.3 Cron (emails and housekeeping)

cPanel, **Cron Jobs**. Copy the PHP path shown on that page and replace `CPANELUSER`. Add both, every minute:
```
* * * * * /usr/local/bin/php /home/CPANELUSER/pagezo/artisan schedule:run >> /dev/null 2>&1
* * * * * /usr/local/bin/php /home/CPANELUSER/pagezo/artisan queue:work --stop-when-empty --max-time=55 >> /dev/null 2>&1
```
If your host only allows every 5 or 15 minutes, emails are delayed by that much. Tell me and I will add the call-by-URL option.

### 4.4 First admin on production

- With a terminal: `php artisan pagezo:make-super-admin you@example.com "Your Name"`, open the link.
- Without one: open the last block in `database/sql/phase-1a.sql`, remove the `-- ` from the two lines, put your own long random token in, change name and email, run it in phpMyAdmin, then open `https://admin.pagezo.app/invite/YOUR-TOKEN`.

### 4.5 Google sign-in

In Google Cloud Console, make an OAuth client (Web). Authorised redirect URI: `https://pagezo.app/auth/google/callback` (and the `http://pagezo.test/...` one for local). Put the id and secret in `.env`. With no id, the Google buttons are hidden.

### 4.6 Brevo

Create an API key in Brevo and put it in `BREVO_API_KEY`. Verify your sender (`MAIL_FROM_ADDRESS`) in Brevo. Test by inviting an admin: the email should arrive within a minute (after the next queue run). I wrote the Brevo call from its v3 transactional API (`POST /v3/smtp/email`, `api-key` header). I have not run it against your account, so check the first email.

### 4.7 Change the domain later

Edit the three domain lines in `.env`, point Cloudflare DNS and SSL at the new domain, then run `php artisan config:clear`. Everyone is logged out once.

---

## 5. The SQL file

`database/sql/phase-1a.sql` creates every table (including Laravel's cache and jobs tables), fills the permissions and roles, and records the migrations as done. Use it **or** `php artisan migrate --seed`. If you used the SQL file, later `php artisan migrate` will only run new migrations.

Every later phase ships its own `phase-1b-1c.sql`, `phase-2a.sql`, ... and `phase-3-support.sql` (platform support chat tables). If you want a clean start use `php artisan migrate:fresh --seed` (export the media table first if you want to keep it).

---

## 6. Updating (every new zip)

1. Back up the database (cPanel, Backup, or phpMyAdmin Export) and the files.
2. Unzip over the project, replace all.
3. If the zip has new migrations: `php artisan migrate --force`, or import its `.sql` file.
4. If you changed `.env` or config: `php artisan config:clear`.
5. If it added Composer packages (the zip's notes will say): run `composer install --no-dev` on your computer and upload `vendor`.

---

## 7. Fixing things

| What you see | Likely cause | Fix |
|---|---|---|
| White page or 500 | wrong permissions or missing `.env` or `APP_KEY` | set `storage` and `bootstrap/cache` to 775, check `.env`, read `storage/logs/laravel.log` |
| `Class "Laravel\Socialite..." not found` | step 1 `composer require` missed | run the `composer require` line again, upload `vendor` |
| Every page says "This website is not available" | the host is not in `PAGEZO_DOMAINS` / `PAGEZO_ADMIN_HOST` | fix `.env`, `php artisan config:clear` |
| 404 on `admin.pagezo.test` | hosts file or Acrylic not set, or the vhost has no `ServerAlias` | repeat step 8 and 7 of section 3 |
| Emails never arrive | cron not running, or `BREVO_API_KEY` empty | check Cron Jobs, `storage/logs/laravel.log`, jobs table `failed_jobs` |
| "Page expired" (419) after log in | `SESSION_DOMAIN` is set, or you switched http/https | keep `SESSION_DOMAIN` empty, match `PAGEZO_SCHEME` |
| Locked out of admin | 5 wrong tries | wait 15 minutes, or reset the lock in phpMyAdmin: `UPDATE admins SET locked_until=NULL, failed_attempts=0 WHERE email='you@example.com';` |
| Lost phone and recovery codes | | another Super Admin uses **Reset 2FA**, or in phpMyAdmin: `UPDATE admins SET two_factor_secret=NULL, two_factor_confirmed_at=NULL, two_factor_recovery_codes=NULL WHERE email='you@example.com';` |
| Subdomain shows a certificate warning | origin certificate missing or SSL mode not Full (strict) | section 4.1 step 4 |
| Wrong IPs in the audit log | Cloudflare proxy off, or new Cloudflare ranges | run `php artisan pagezo:cloudflare-ips` and copy any listed range into `config/pagezo.php` |

---

## 8. Adding things (for the developer)

- **A new admin permission:** add the key to `config/permissions.php`, put it on roles in `config/roles.php`, run `php artisan db:seed --class=RolesAndPermissionsSeeder`. Existing roles keep what they have: tick the new box in Admin, Roles.
- **A menu item:** add a line to `config/menus.php` (`can` is the permission, `patterns` highlights it).
- **A new admin page:** route inside the `admin.` group in `routes/web.php`, controller in `app/Http/Controllers/Admin`, `$this->authorize('your.permission')` first, view extending `layouts.dashboard` with `['area' => 'admin']`.
- **Audit something:** `AuditLogger::log('thing.did', $model, $before, $after, 'note')`.
- **An icon:** copy the SVG from lucide.dev into `resources/icons/NAME.svg`, use `<x-icon name="NAME" />`.
- **Colours:** change them only in `public/css/tokens.css`.
- **Nothing is stored on the server as media.** Uploads, logos and files go to Cloudflare R2 from Phase 1C. Only logs, cache and sessions live on the server.

---

## 9. Licences

The dashboard layout is built on AdminKit 4.1.0 (MIT licence, Copyright 2026 Paul Laros). The licence notice stays at the top of `public/dashboard/css/app.css`. Icons are from Lucide (ISC). Fonts: Plus Jakarta Sans and Inter (SIL Open Font Licence).

---

## 10. What Phase 1B and 1C added

- **Plans and limits** (Admin, Plans): prices are in **USD only**. Customers see an estimate in their own currency (NGN to start) and are always charged in USD. Free, Starter and Pro are seeded as starting plans: change the names, prices and limits to what you want.
- **Exchange rates:** fetched once a day from `open.er-api.com` (free, no key) by `rates:fetch`. Shown only for display. "Fetch rates now" is in Admin, Settings. A link to the provider is shown next to converted prices, as their terms ask.
- **Feature Manager** (Admin, Feature Manager): which plan has which feature, and pause a feature for everyone. Per-customer overrides are on the customer page.
- **Billing with Bachs:** checkout, trial, cancel at period end, plan change, card update (Bachs portal), PDF receipts, webhooks, reminder emails, failed-payment grace period, sites offline when the final renewal fails and back online when a payment goes through.
- **Coupons** (Admin, Coupons).
- **Subscriptions, Payments, Webhooks** screens, refunds, CSV export.
- **Tracking** for Meta, TikTok and X (Admin, Tracking), cookie banner with a consent log.
- **Legal documents** (Admin, Legal documents): five documents in plain words, versioned, with draft and publish.
- **Marketing site:** home, features, pricing, templates, blog, careers, contact, help centre (11 guides), legal pages, log-in and register. Text is not editable from admin (as you asked); pictures, videos, logos, favicon and the announcement bar are.
- **AI-agent friendly:** `robots.txt` (AI crawlers allowed on public pages), `sitemap.xml`, `llms.txt`, `llms-full.txt`, JSON-LD, clean server-rendered HTML.
- **Admin Overview** shows a launch checklist.

## 11. Bachs setup (platform billing)

1. In `.env` set `BACHS_ENV` (sandbox first), `BACHS_SECRET_KEY`.
2. In the Bachs developer portal add a webhook with the address shown in Admin, Settings, subscribed to: `checkout.completed`, `customer.subscription.created`, `customer.subscription.updated`, `customer.subscription.deleted`, `invoice.created`, `invoice.paid`, `invoice.payment_failed`, `refund.paid`. Copy its signing secret into `BACHS_WEBHOOK_SECRET`.
3. In Bachs create **recurring products in USD**. For each paid plan: monthly, yearly, and (if the plan has a trial) the same two with a trial. Admin, Plans shows the exact amount to use. Paste the product ids (they start with `prod_`) in Admin, Plans.
4. **Coupons:** Bachs does not discount subscription checkouts. So for each coupon, make a product at the discounted price per plan and period, and paste its id in Admin, Coupons. After the discount cycles are used, the customer is moved back to the normal product.
5. Test the whole flow in sandbox: subscribe, trial, cancel, failed payment.

## 12. Cloudflare R2 setup (all pictures, videos and logos)

1. Cloudflare, R2: create a bucket. Create an API token with Object Read and Write on that bucket. Put the key id, secret, bucket and endpoint in `.env`.
2. Give the bucket a public address (a custom domain like `media.pagezo.app` is best) and put it in `R2_PUBLIC_URL`.
3. Bucket, Settings, **CORS policy** (this is what lets the browser upload straight to R2):
   ```
   [{"AllowedOrigins":["https://admin.pagezo.app","http://admin.pagezo.test"],"AllowedMethods":["PUT","GET","HEAD"],"AllowedHeaders":["*"],"MaxAgeSeconds":3600}]
   ```
4. Admin, Settings, **Test Cloudflare R2**. Then upload the logo and favicon in Admin, Branding.
5. Nothing is ever saved on the web server. If R2 is not set up, the site shows built-in placeholders and uploads are switched off.

## 13. More cron and queue work

The two cron lines from section 4.3 are all you need. The scheduler now also: writes a heartbeat every minute, sends reminders daily, reconciles subscriptions hourly, fetches exchange rates daily, retries failed webhooks and tracking events every five minutes.

## 14. Honest list of what to check first

- I could not run Laravel, Bachs, Brevo or any ad platform here. Run `php artisan test`, then do one full sandbox purchase.
- Bachs fields I had to assume because the docs page did not show them: the cancellation reason on a deleted subscription, and the charge id inside `invoice.paid` (needed for refunds). If a refund says there is no charge id, send me one `invoice.paid` payload from Admin, Webhooks.
- Tracking event names for Meta and TikTok are the standard ones. X needs event ids made in X Events Manager (`X_EVENT_ID_*`).
- The legal texts and the refund rules are sensible defaults, not legal advice. Edit them and have a lawyer read them.
- Not built yet (later phases): website editor and AI in the editor (live edits as you chat), custom domains, store, bookings, courses, support chat, newsletters, blog and careers admin. The blog and careers pages already read from the database and show an empty state until posts and jobs exist.

## 15. What Batch A added (Phases 2 and 3: sites, editor, AI)

Your customers can now build and publish real websites, and every AI feature is wired to models you control.

- **Sites** (customer dashboard, "My sites"): create a site with a free address `slug.yourdomain.com`, pick a starter template or leave it empty. Site types: store, services, courses, business, portfolio, giving, link-in-bio. Publish / unpublish, delete.
- **Starter templates**: 14 seeded templates (2 per category: Courses, Bookings, Store, Business, Portfolio, Giving, Link-in-Bio) with real sample pages. `php artisan db:seed --class=SiteTemplatesSeeder` (or already in `database/sql/phase-2a.sql`).
- **Editor** (GrapesJS, committed to `public/vendor/grapesjs/`, no CDN and no Node on the server): multi-page site editing, drag-and-drop sections from a 15-item section library, shared Design Tokens (colours, fonts, radius, width) that apply to every page, per-page SEO, and **section locking**: select a section, press "Lock section", and the AI will never change it.
- **AI chat inside the editor (live)**: open the AI tab, type a change in plain words, press Ask. The AI answers with small page operations and the canvas updates **immediately** (Ctrl+Z undoes, nothing is saved until you press Save). Locked sections are protected twice: the server drops edits targeting them and the browser refuses them too.
- **AI site builder**: describe your business in two sentences on the site page; the AI generates home, about and contact with copy and a colour theme. One credit charge per build, refunded if it fails.
- **Media library**: every customer uploads pictures and videos straight to R2 with presigned URLs (plan limits `storage_mb` and `max_file_mb` apply). SVGs are sanitised like the marketing ones.
- **Custom domains**: three drivers in `.env` (`PAGEZO_DOMAIN_DRIVER`): `cloudflare_for_saas` (older option; the default is now `pxxl`, see section 20), `cpanel_addon`, `manual`. Ownership is proven with a TXT record `_pagezo.domain` or the token URL `/.well-known/pagezo-verify/{token}`. Verified domains are served from the static cache too.
- **Static site cache**: publishing writes every page as plain HTML under `storage/app/static-sites/{host}/`. A tiny middleware serves those files before Laravel boots, so a published page costs almost nothing to serve. Editing refreshes the cache automatically; unpublish/delete clears it.
- **Admin AI Model Manager**: 8 AI roles (site_builder, block_editor, catalog_importer, marketing_copy, flyer_generator, video_promo, storefront_assistant, voiceover). Add any provider model, assign a primary + fallback per role, set credit costs, press Test. A seeder pre-fills recommended cheap models (`AiModelsSeeder`) so you only paste keys.
- **Admin AI Settings**: one encrypted key per provider (stored with Laravel Crypt; never shown again), daily and monthly USD spend caps, and the global AI kill switch.
- **AI usage log** (Admin, AI Usage): every call with role, model, tokens, credits and USD cost, filters and CSV export.
- **Credits**: plan limit `ai_credits_month` (as you asked; the old spec name `ai_credits_per_month` is dropped) plus per-feature limits `promo_videos_month`, `flyers_month`, `storefront_chat_messages_month`. Credits are reserved before each call and refunded automatically when a call fails. Failed calls never cost the customer anything.
- **Feature Manager**: 12 new feature keys registered (whatsapp_checkout, catalog_importer, sales_funnels, protected_delivery, booking_deposits, link_in_bio, custom_tracking_code, ai_video_creator, ai_flyer_generator, ai_copywriter, smart_invoices, storefront_ai_chat) and ticked sensibly on Starter/Pro. Pause any of them in Admin, Feature Manager.
- **Marketing site**: new feature pages (AI marketing studio, WhatsApp orders, digital delivery, Link-in-Bio), a fourth home panel, new FAQs, pricing copy and menu/footer updates. The templates page now lists the real seeded templates.
- **Security**: AI HTML goes through a DOM cleaner (no scripts, event handlers or javascript: URLs); locked sections cannot be touched by AI; provider keys are encrypted at rest; AI output CSS is validated; seller custom-code slots stay owner-only; the CSP allows the seller site to load its base stylesheet and fonts from your primary domain only.
- **Docs**: everything (install, cPanel deploy, owner guide, env, troubleshooting) lives in this README. There is no `docs/` or `install/` folder.
- **New Composer packages: none.** GrapesJS is committed as files. Everything else uses what Phase 1 already had.
- **SQL file**: `database/sql/phase-2a.sql` (tables + AI models + templates + new feature keys), for installs without a terminal.

Batch A deliberately does **not** include: store/bookings/courses internals, catalog importer, funnels, invoices, promo video/flyer makers and the storefront chat widget (they ship in Batch B; their AI roles, limits and feature toggles are already in place).

## 16. What Batch B added (Phases 4-6: store, bookings, courses, AI studio)

Your customers can now sell and teach on their sites, and the AI studio promotes their products for them.

- **Store**: products with options (size/colour style add-ons with price deltas), stock, categories, delivery zones with fees, discount codes, and a real checkout. The seller connects **their own** Paystack or Flutterwave account (secret key, encrypted at rest) — money never passes through you. Bank transfer / pay-on-delivery / **WhatsApp ordering** all work without any provider. Orders live in the dashboard with statuses, invoice PDFs and CSV export; webhooks (`/_pz/pay/webhook/paystack|flutterwave`) plus a callback verify payments; stock decrements, buyer confirmation emails and seller notifications fire when an order is paid.
- **Live store on published sites**: a new "Store (live products)" editor section renders the real catalog client-side from `/_pz/products` (the static cache stays valid while prices change). Buyers check out in a modal (online payment) or get a pre-filled WhatsApp message with their chosen options.
- **Bookings**: services with duration, buffer, price and optional deposit %, weekly availability rules, closed dates, time zone, minimum notice. The "Booking" editor section shows live services from `/_pz/services`; buyers pick a day/time from real free slots (`/_pz/slots`) and the slot is locked inside a DB transaction (`BookingSlots::reserve`), so no double bookings. Deposits collect through the same payment pipeline (a mini-order tagged `booking_deposit:`). Reminder emails go a day before and an hour before (`pagezo:booking-reminders`, hourly, wired into `routes/console.php`).
- **Courses and students**: courses with text/video/download lessons, free previews, drip release (lesson N unlocks N x drip days after enrolment), progress tracking, and automatic certificates (dompdf, in the site's colours, numbered) on completion. Students are per-site accounts (`site_customers`, guard `site`) with sign-in/registration on the seller site (`/login`, `/register`, `/learn`); buying a paid course creates the account, enrols the student and emails them.
- **Protected delivery**: digital products and lesson files go out as `/d/{token}` links that expire (default 30 days) and count downloads (default 3), then stream straight from R2 with a 10-minute presigned URL. (Honest note: true per-buyer PDF stamping needs FPDI, a paid licence for modern PDFs — expiring links, limits and per-buyer tracking ship instead; our own generated invoices and certificates ARE stamped.)
- **AI studio** (dashboard, site, AI studio): **flyers** (square or WhatsApp-Status, from the real product and brand colours), **ad/social copy** (Instagram/TikTok/WhatsApp/Facebook, 3 variations, no invented facts), and **promo videos** (5-second vertical: script written by the cheap copywriter model, then rendered through Replicate on the queue — the seller sees "working..." and refreshes). Everything lands on R2 under `sites/{site}/studio/` and in the outputs grid with download/copy/delete.
- **AI catalog importer**: paste an Instagram caption or upload up to 8 product photos; the vision model (role `catalog_importer`) reads names/prices/descriptions into an editable preview, and only confirmed rows become products (hidden until priced). Prices are parsed against the shop currency.
- **AI storefront assistant**: a floating chat widget on the published site (toggle in Store settings) that answers from the real catalog, services and contact details, counts against `storefront_chat_messages_month`, rate-limited, and degrades to "message us directly" when out of credits or the AI is off.
- **Smart invoices**: per-order PDF invoices in the seller's colours (`InvoiceService`), instant payment links through the connected provider.
- **CSP**: the primary origin is now also allowed for `script-src` (the storefront script), and `form-action` covers Paystack/Flutterwave checkout redirects.
- **New cron**: nothing new to add — the hourly cron from README 4.3 now also runs `pagezo:booking-reminders` via `routes/console.php`.
- **SQL**: `database/sql/phase-2b.sql` (13 tables) for installs without a terminal. No new Composer packages (dompdf was already in the Phase 1 list).

Batch B deliberately keeps for Batch C: platform admin views for orders/bookings (sellers manage their own), product reviews, support tickets, newsletters/blog/careers admin, and final hardening + QA.

## 17. What Batch C added (Phase 7: reviews, support, newsletters, platform content)

The last of the roadmap features, wired to permissions and menus you already had.

- **Real-buyer reviews**: every paid order email carries a private review link (`/r/{token}`); only that token can post a review, so nobody reviews what they never bought. Reviews land as *pending*; the seller publishes or rejects them in Reviews; the buy modal on the published site shows up to 3 published reviews via `/_pz/reviews`. Ratings are 1-5 with no invented quotes anywhere.
- **Support tickets**: the seller's Contact section gained a live form mode (editor: contact section props `form` and `newsletter`) that posts to `/_pz/contact` and creates a ticket, emails the seller, and can opt the buyer into the mailing list. Sellers answer from their dashboard (reply emails go out, tickets close/reopen); admins see every site's inbox (permission `support.view`), can reply, assign (`support.assign`) and close (`support.close`).
- **Newsletters**: subscribers collect from the site form and pasted imports (plan limit `email_subscribers` enforced, one-click unsubscribe link in every campaign via `/s/{site}/unsubscribe/{id}`). Campaigns send through Brevo (queued, chunked), are recorded per site with recipient counts.
- **Platform content admin**: blog posts and careers jobs now have admin CRUD (permissions `blog.manage`, `careers.manage`) feeding the existing public pages. Bodies are stored as plain text and escaped on render (no raw HTML in platform copy).
- **Admin commerce oversight**: Orders and Bookings across ALL customer sites, searchable, filterable, CSV export (`websites.view` / `reports.export` permissions), plus quick counts on the admin overview via `AdminCommerceController::snapshot()`.
- **Hardening**: rate limits on every public storefront endpoint (`checkout`, `book`, `contact`, `subscribe`, `reviews`, buy-course, review submit), webhook signature verification (HMAC for Paystack, verif-hash for Flutterwave), per-site scoping on every query, review tokens single-use, unsubscribe tokenised per subscriber, and blog/careers copy escaped at render.
- **SQL**: `database/sql/phase-2c.sql` (5 tables + `review_token` column). No new Composer packages.

This completes the 7-phase roadmap. Remaining polish candidates for a v1.1: re-issued download links button, per-buyer PDF watermarking (needs FPDI licence), product reviews display stars on the storefront grid, and automated test suite runs on your machine (`php artisan test`) as you go.


---

## 18. Corrections round (fixes against the v6 spec)

- **Website types**: the AI can build any kind of website (store, services/bookings, courses, business, portfolio, giving, link-in-bio, or "something else" with a description). Only **Store, Bookings and Courses** have a backend (products/orders, services/slots, courses/students) and integrations. The others are front-end only: the dashboard menu, the editor section list, the AI builder and the public endpoints all hide or refuse backend features for them. Contact form and newsletter work for every type.
- **Marketing Studio** (sidebar, top level): choose a website, choose a product or course, then press a tool (square flyer, WhatsApp Status flyer, ad/social copy, promo video). Credits are shown at the top and every result is saved under "Your creations". Images and videos are made by the AI provider APIs only; nothing needs ffmpeg, so it runs on cPanel.
- **Support**: sellers get a Help pop-up (bottom corner and top bar) with live polling chat, attachments straight to R2, and a "My support" history page. Admins get "Support chats": filters, assign/transfer, internal notes, join, priority/category/tags, canned replies, close/reopen, ratings. Tables are in migration `2026_12_18_000001_create_platform_support_tables.php` or `database/sql/phase-3-support.sql`. Setting `support.reopen_days` (default 7) controls how long a closed chat can be reopened. Contact-form messages from a seller's own visitors stay under "Site messages".
- **Dark mode**: fixed in `public/dashboard/css/pagezo-theme.css` (the light theme variables were overriding the dark ones). Checked for 4.5:1 text contrast on dashboard, admin and auth pages.
- **Template seeder**: same way of working; currencies are dollars and addresses/phones are US placeholders. The deleted `public/vendor/pagezo/tpl` folder is fine: missing pictures fall back to a grey placeholder you can replace from the admin.
- **Billing (Bachs)**: untouched.

- **Seller payments** (Store setup, each seller connects their OWN account; money never passes through you): Paystack, Flutterwave, Stripe, Bachs.io, PayPal and Moniepoint. A seller can connect several and choose which one buyers use. Each has a webhook at `/_pz/pay/webhook/{provider}` with signature checks and the buyer return page verifies the payment with the provider before marking the order paid. How each one works:
  - Stripe: hosted Checkout Session, verified by fetching the session; webhook `checkout.session.completed`, signing secret `whsec_`.
  - Bachs.io: creates a one-off product then a checkout session (same two calls the platform billing uses), webhook event `checkout.completed`, header `X-Bachs-Signature-V2`. The sandbox tick uses `sandbox-api.bachs.io`.
  - PayPal: Orders v2 (create then capture on return), webhook `PAYMENT.CAPTURE.COMPLETED` verified through PayPal's verify-webhook-signature call (needs the webhook ID).
  - Moniepoint: collections run on Monnify (API key, secret key, contract code); init-transaction, status query by payment reference, webhook `SUCCESSFUL_TRANSACTION` with HMAC-SHA512 in `monnify-signature`.
  - Not tested live: I had no seller accounts. Please run one test payment per provider in sandbox. For Bachs the exact "paid" status word returned by the checkout lookup is not in their public pages, so the return page accepts completed/paid/succeeded, and the webhook is the reliable signal. The platform Bachs billing code was not touched.
  - The plan limit name `ai_credits_month` is kept as it is.

- **Support chat merge**: on a chat, admins pick another chat from the same customer and press Merge. Messages and files move over, the old chat closes (hidden from the customer) and cannot be reopened. Needs the `merged_into_id` column (in the migration and in `database/sql/phase-3-support.sql`; if you already ran the old SQL, run `ALTER TABLE support_chats ADD COLUMN merged_into_id CHAR(36) NULL, ADD KEY support_chats_merged_into_id_index (merged_into_id);`).
- **System and updates** (Admin sidebar, System): health checks (PHP, extensions, database, folders, cron, R2, email, Bachs key, debug), a cron-by-web-address (for cPanel hosts where you prefer `wget`: `wget -q -O /dev/null "https://yourdomain/_cron/TOKEN"`, every minute), and an Updates page: upload new files over the old ones, then press Apply update (runs migrations, clears caches, resets opcache). New permissions `system.view` and `system.manage` (Super Admin has them).
- **Screen demo recorder** (Marketing Studio, Open recorder): records a screen, window or tab in the browser with a styled background and frame, smooth zoom you control (slider, buttons, click the preview to aim it), optional microphone, saves straight to R2. Output is WebM (MP4 on Safari). Limit: a web page cannot read your mouse position over other windows, so the zoom is manual, not automatic on clicks. Your R2 bucket CORS must allow PUT from your app domain (same as the other direct uploads).
- **DHL Express and FedEx** (Store setup, International carriers): sellers add their own account keys and ship-from address. The checkout then asks country, city and postcode and shows live prices next to Shipbubble and flat zones. Prices are re-quoted on the server when the order is placed. Written from the public MyDHL and FedEx REST docs but not run against live accounts: test once in each sandbox.

- **Donations** (NGO, charity and community sites are now the 4th backend type): a "Donate" section for the page editor and AI builder, suggested amounts, campaigns with goals and progress bars, supporters list (donors can stay anonymous), thank-you email, bank-transfer gifts the organisation marks as received, CSV export, and a monthly reminder email for donors who tick "remind me each month" (cron command `pagezo:donation-reminders`). Gifts are paid through the organisation's own connected provider (Payment settings). Monthly gifts are reminders, not automatic card charges. Tables: migration `2026_12_18_000002_create_donation_tables.php` or `database/sql/phase-3-donations.sql`.
- **Labels and tracking** (Orders page): for orders placed with a DHL or FedEx option, a paid order shows "Buy label". The label PDF is saved to R2, the tracking number is emailed to the buyer, and "Check status" asks the carrier for the latest event. Any order can also get a tracking number typed by hand (DHL, FedEx or other). Needs migration `2026_12_18_000003_add_tracking_to_store_orders.php` or `database/sql/phase-3-tracking.sql`. Written from the public carrier docs, not run on live accounts: buy one sandbox label per carrier first. International parcels send a simple customs line per item; adjust if your carrier asks for more.
- **Setup page** (no install folder): add `SETUP_KEY=a-long-secret` to `.env` (plus your database and domain settings), open `https://yourdomain/setup`, check the server, press Create the database, then create the first Super Admin. It locks itself when finished (a file `storage/app/installed.lock` and the existing admin). Delete the `SETUP_KEY` line afterwards if you like.
- **Fixed on the way**: the Store settings page had no address, so sellers could not reach it to connect payments. It now opens from the Store and Orders pages and the sidebar.

Not included: the AI donation receipts as PDF, and automatic recurring card charges for monthly gifts.

---

## 19. Easy-to-use round: new look, notifications, asset pickers, Studio

**Files**: copy everything in this zip over your project (same folder paths). No route was removed or renamed; new routes were added only.

**Install steps (in this order)**
1. `composer require minishlink/web-push` (only needed for browser push; the bell and email work without it).
2. Run the migration `2026_12_21_000001_notifications_uploads_and_media.php`, or import `database/sql/phase-5-notifications-uploads.sql` by hand (it adds `app_notifications`, `push_subscriptions`, `site_files`, 4 columns on `users`, `videos` on `store_products` and `courses`, and `size` on `studio_items`).
3. `php artisan pagezo:vapid` prints a key pair. Put the lines in `.env`: `VAPID_PUBLIC_KEY=`, `VAPID_PRIVATE_KEY=`, `VAPID_SUBJECT=mailto:you@yourdomain`. Then `php artisan config:clear`.
4. Cron: one line `* * * * * php /path/artisan schedule:run`. Queue: one worker command for everything, `php artisan queue:work --queue=newsletters,default`.
5. Test: `php artisan pagezo:notify --user=USER_ID --force` sends one notification to that user right now.

**1. New look**: marketing site (home, header with a wider mega menu that stays open while you move into it, FAQ, studio demos) and the user app (lighter sidebar, "Your next step" card and a 6-step progress list on the dashboard, mobile and dark mode). Admin and the editor were not touched. Styles for the app side are in `public/dashboard/css/pagezo-app-ui.css` and use the `:has()` selector (all current browsers).

**2. Notifications**
- Bell in the top bar: All / Unread, Mark all as read, empty state. Full page at `/app/notifications`.
- Every 30 minutes `pagezo:notify` looks at each user (sites, sales, orders, bookings, payments, plan, unpublished site, newsletters, help articles, blog posts, inactivity), picks ONE topic, and sends it as a bell item, a browser push and an email together. Topics rotate; the same topic is not repeated for a few days. Pre-written hook copy lives in `config/notification_topics.php` (edit freely).
- The browser asks for permission with a friendly pop-up after login.
- Safety limits in `config/notifications.php` (env: `NOTIFY_MIN_GAP_MINUTES` default 120, email gap 12 h, max per day 6, quiet hours 22:00 to 07:00 in the user's time). The job runs every 30 minutes, but one user is only messaged once the minimum gap has passed. Set `NOTIFY_MIN_GAP_MINUTES=30` if you truly want every 30 minutes; be careful, this can annoy users and hurt your email sender reputation. Emails carry an unsubscribe link (signed), and users can switch email or browser notifications off.

**3. Asset pickers**: one pop-up (`My assets` / `Upload new`) used wherever a link or path was asked. Component `<x-asset-field>`. Website details: favicon and share image. Products: pictures and videos (first picture is the main one), and the digital download file is uploaded (not a typed path). Courses: pictures and videos, and lessons take a video or file by upload or from assets (a YouTube/Vimeo link still works). Private files go to `sites/{userId}/files/` and count against storage. New routes `app.assets.*`. Your R2 bucket CORS must allow PUT from your app domain (same as other uploads).
- Storefront JSON now also carries `images` and `videos` per product; your public shop script can use them (the main `image` is unchanged).

**4. Studio**: one chat-style box. Tools: Ads video (was Promo video), Flyer, Ad copy, Remove background, Enhance. Any size (wide, tall, square or custom width by height), pictures optional, flyers ask what they are for, WhatsApp Status option removed. The screen recorder opens without a website (`app.studio.recording.*` routes). Plan and limit keys (such as `promo_videos_month`) were kept so nothing breaks; only the names shown changed. Ads video sizes are sent to the video model as text, so the exact shape depends on the model you assigned.
- Newsletter page: the queue-worker messages are gone and all sent newsletters are listed (25 per page).
- Store settings: WhatsApp number is optional.

---

## 20. Hosting on Pxxl (Cloudflare only for your own DNS)

Pxxl runs the app, issues certificates and handles customer domains through its API. Cloudflare only holds the DNS records for pagezo.app. No Worker, no Cloudflare for SaaS.

You need the Pxxl **Plus** plan or higher (API keys, wildcard domain, customer domains). Plus allows 100 customer domains per project, Pro 1,000.

### 20.1 Deploy
1. Deploy the Git repository as a project.
2. Add a MySQL database and put its details in the environment variables.
3. Run `php artisan migrate --force` (first install: add `--seed`) as a Pxxl **Job**.
4. Add a Pxxl **Cron job** every minute: `php artisan schedule:run`.
5. Run `php artisan queue:work --tries=3` as a second service (see "Multi-service apps" in the Pxxl docs).
6. Keep `SESSION_DOMAIN` empty. Files on the container disk are lost on deploy unless you add a volume; media stays on R2.

### 20.2 Your own domain
1. In the project, **Networking, Domains**: add `pagezo.app`.
2. Add a wildcard for `*.pagezo.app` (free subdomains and `admin.pagezo.app`). Pxxl shows three records: `A *`, `CNAME _acme-challenge`, `TXT _pxxl-challenge`.
3. In Cloudflare DNS, delete the old `@`, `*` and `admin` records, then add exactly what Pxxl shows. Set them all to **DNS only** (grey cloud). Keep your MX and email TXT records.
4. Keep `_acme-challenge` for good: Pxxl needs it at every certificate renewal.

### 20.3 API key and project ID
1. Pxxl account settings: create an API key with the `domains` scope.
2. Copy your project ID from the project's settings or address bar.

### 20.4 Environment variables
```
PAGEZO_DOMAINS=pagezo.app
PAGEZO_ADMIN_HOST=admin.pagezo.app
PAGEZO_SCHEME=https
PAGEZO_DOMAIN_DRIVER=pxxl
PXXL_API_KEY=your-key
PXXL_PROJECT_ID=your-project-id
```
Delete any `CF_API_TOKEN`, `CF_ZONE_ID`, `CF_CNAME_TARGET` and `CF_EDGE_SECRET`. Redeploy after changes.

### 20.5 Test
1. `https://pagezo.app`, `https://admin.pagezo.app` and a published `slug.pagezo.app` load with a padlock, and styles load.
2. In a site, add a domain you own, add the records shown, press **Check now**.
3. Remove it and confirm it also disappears under Networking, Custom hostnames.

---

## 21. AI Skills
Admin, **AI**, **AI Skills** shows what each AI feature is told to do. Edit and save, reset to the original, or add your own skill. Saved in the `ai_skills` table (`database/sql/phase-6-ai-skills.sql` or `php artisan migrate`). The built-in ones are copied in the first time you open the page.
