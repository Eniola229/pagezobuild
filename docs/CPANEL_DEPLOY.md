# cPanel deploy

Production install steps are in the README (section 4). This file covers what Batch A changes or adds on a shared cPanel host.

## Files and folders

- Nothing moves. The app lives in `/home/USER/pagezo`, `public_html` holds the contents of `pagezo/public` (or the document root points at `pagezo/public`).
- New static files to upload with the rest: `public/vendor/grapesjs/` (editor), `public/vendor/pagezo/` (editor chrome, published-site stylesheet and fonts).

## Database: two ways, pick one

- With terminal: `php artisan migrate --force` (the Batch A migration `2026_12_15_000002_create_sites_and_ai_tables.php` creates 8 tables).
- Without terminal: import `database/sql/phase-2a.sql` in phpMyAdmin. It creates the same tables and inserts the 14 starter templates, the 10 recommended AI models, the role assignments and the 12 new feature keys. It never changes your Phase 1 rows.

After either: `php artisan db:seed --force` is safe too — every Batch A seeder only adds what is missing.

## New cron (nothing new, actually)

The two cron lines from README 4.3 still cover everything in Batch A. The static site cache is written on publish, not on a schedule. Queue workers handle the AI jobs the same way they handle emails.

## storage folder

`storage/app/static-sites/` now holds the published-site HTML cache. Make sure `storage` is writable (755 or 775). If a site page does not pick up an edit, see `docs/TROUBLESHOOTING.md`.

## Custom domains on cPanel

Pick a driver in `.env` (`PAGEZO_DOMAIN_DRIVER`):

1. **cloudflare_for_saas** (default, no cPanel work per domain): create a Cloudflare API token with `Zone > Custom Hostnames > Edit` for your zone, put it and the zone id in `CF_API_TOKEN` / `CF_ZONE_ID`. Customers add their domain in their dashboard, add one CNAME to your main domain plus the TXT record shown to them, press Check. SSL is issued by Cloudflare automatically.
2. **cpanel_addon**: you add each customer domain in cPanel, Domains, and point their DNS at your server IP. The customer's Check button confirms ownership and flips the site live on that host.
3. **manual**: instructions only. Same TXT/token verification, no Cloudflare API calls.

Wildcard hosts: the `*` subdomain and the `.well-known/pagezo-verify/{token}` route answer through the same vhost you already created; nothing new to configure.

## R2

Same bucket as Phase 1. Customer uploads go to `sites/{user-id}/media/...` in the bucket (marketing media stays in `platform/...`). The R2 CORS policy from README section 12 already allows the PUTs; both `admin.pagezo.app` and your primary domain must stay in `AllowedOrigins` (the editor runs on the primary domain, logged in).

## Go-live checklist for Batch A

1. `php artisan config:clear` after editing `.env`.
2. Import or migrate, then seed (above).
3. Admin, AI Settings: paste provider keys, set spend caps. Admin, AI Models: press Test on one model per role.
4. Admin, Feature Manager: review which plans get the new features.
5. Create a test site as a customer, build with AI, edit, publish, open `slug.yourdomain.com` in a private window (not logged in) to confirm the static cache serves it.

## Batch B additions on cPanel

- Database: with terminal `php artisan migrate --force`; without, import `database/sql/phase-2b.sql` (13 new tables, no seed rows, touches nothing else).
- Cron: no new lines. The existing cron now also runs booking reminders because they are registered in `routes/console.php`.
- Queued jobs: promo videos run on the queue (Replicate takes minutes). With `QUEUE_CONNECTION=sync` they would block the browser request and hit PHP timeouts, so set `QUEUE_CONNECTION=database` in production and keep the cron running. The hourly cron plus the same `php artisan queue:work --tries=1` supervisor note from README 4.3 covers it.
- Seller payment webhooks: each seller configures `https://their-site.domain/_pz/pay/webhook/paystack` (or `/flutterwave`) in their own provider dashboard; nothing to set up per seller on cPanel.
- Storage: studio outputs and uploads go to the same R2 bucket under `sites/{site-id}/...`.

## Batch C additions on cPanel

- Database: `php artisan migrate --force` or import `database/sql/phase-2c.sql` (5 tables + one new column on `store_orders`).
- Nothing new for cron or queues; newsletter campaigns ride the existing queue.
- Brevo: campaigns use the same BREVO_API_KEY as transactional email. If you send very large lists, keep them under Brevo's sending limits (sellers see an error, nothing is lost - they resend).
