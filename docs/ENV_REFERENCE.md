# .env reference

Every variable Phase 1 used still works (see `.env.example`). Batch A adds the lines below. Nothing else changed. AI provider keys are NOT in `.env`: they are typed in Admin, AI Settings and stored encrypted in the database, so you can change them without touching the server.

## New in Batch A

| Variable | Example | What it does |
|---|---|---|
| `PAGEZO_DOMAIN_DRIVER` | `cloudflare_for_saas` | How custom domains connect: `cloudflare_for_saas` (automated), `cpanel_addon` (you add them in cPanel), `manual` (instructions only). Default: `cloudflare_for_saas`. |
| `CF_API_TOKEN` | (Cloudflare token) | Cloudflare API token with **Zone > Custom Hostnames > Edit** on your zone. Only needed for `cloudflare_for_saas`. |
| `CF_ZONE_ID` | (32 hex characters) | The zone id of your main domain, shown on the Cloudflare zone overview page. |
| `AI_OPENAI_KEY` | (empty) | Optional local-testing fallback only. In production leave it empty and use the admin panel. |

## Quick start copy (production)

```
PAGEZO_DOMAIN_DRIVER=cloudflare_for_saas
CF_API_TOKEN=
CF_ZONE_ID=
```

## Editor assets (config, not .env)

The editor and published-site assets are served from `public/vendor/`:

- `public/vendor/grapesjs/grapes.min.js` and `grapes.min.css` (GrapesJS 0.21.13, committed - no CDN)
- `public/vendor/pagezo/builder.js`, `builder.css` (editor chrome)
- `public/vendor/pagezo/site-base.css`, `site-fonts.css` (what published sites load from your primary domain)

If your host blocks uploads of many small files, zip the two folders and extract on the server with File Manager.

## Where things live now

| Setting | Where |
|---|---|
| AI provider keys | Admin, AI Settings (encrypted) |
| AI models per role | Admin, AI Models (database) |
| USD spend caps, kill switch | Admin, AI Settings (database) |
| Site name, WhatsApp, tracking slots per customer site | Customer dashboard, site settings |
| Feature on/off per plan | Admin, Feature Manager |
| Plan limits (incl. the 4 AI ones) | Admin, Plans |

## Batch B: nothing new to set

Seller payment keys (Paystack/Flutterwave) and the shop currency are per-site, typed in the seller's dashboard (Store settings) and stored encrypted in the database. Webhook URLs live in each seller's own provider dashboard (`https://their-site.domain/_pz/pay/webhook/paystack|flutterwave`). For local testing of queued videos keep `QUEUE_CONNECTION=database` and run `php artisan queue:work`.

## Batch C: nothing new to set

Reviews, tickets and campaigns use the existing Brevo key and database queue. All rate limits and permission gates are in code, not .env.
