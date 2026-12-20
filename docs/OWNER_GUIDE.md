# Owner guide (day-to-day)

Everything you run as the platform owner, updated for Batch A.

## Your daily screens

| Screen | What it does |
|---|---|
| Admin, Overview | Health, launch checklist, cron heartbeat |
| Admin, AI Models | Which model each AI feature uses, credit costs, connection tests |
| Admin, AI Settings | Provider API keys (encrypted), spend caps, kill switch |
| Admin, AI Usage | Every AI call: who, what, tokens, credits, USD |
| Admin, Websites | Every customer site; pause or delete one |
| Admin, Feature Manager | Turn features on/off per plan, pause a feature for everyone |
| Admin, Plans | Prices and limits, including the four AI limits |

## Setting up the AI (10 minutes)

1. **Keys** - Admin, AI Settings. Paste at least one key. Recommended starting set:
   - **DeepSeek** (deepseek) - cheapest good text model. A few dollars covers thousands of site builds and edits.
   - **Google AI Studio** (gemini-2.0-flash) - nearly as cheap, very fast, also reads photos (needed for the catalog importer in Batch B).
   - **OpenAI** (gpt-4o-mini) - the reliable fallback; also does images (gpt-image-1) and voiceover.
   - **Together AI** (FLUX Schnell) - flyer images at about a third of a cent each.
   - **Replicate** - promo videos (Kling/MiniMax). Costs real money per video (about $0.20-0.30); keep the monthly video limit low at first.
2. **Caps** - same screen: daily USD cap 20, monthly 200 to start.
3. **Test** - Admin, AI Models, press Test on one model per role. A pass means the key and the model id are right.
4. That is all. The seeder already assigned cheap models to every role; you can swap any role to any model on any provider at any time.

## AI credits (how customers get billed for AI)

- Each plan has `ai_credits_month` (Free 0, Starter 0, Pro 300 by default) plus `promo_videos_month`, `flyers_month`, `storefront_chat_messages_month`. Change any of it in Admin, Plans.
- One AI edit in the editor costs 1 credit by default; a site build costs 1; a promo video costs 5 (model credit cost, editable). Credits are only spent when a call succeeds - failures refund automatically.
- Customers who run out see a plain message with what to do. The AI tab hides itself when the plan has no `ai_editor`/`ai_site_generation` feature.

## What customers get in Batch A

- My sites: create from 14 starter templates or from one AI prompt; free address `name.yourdomain.com`; publish/unpublish.
- Editor: sections, drag and drop, shared design tokens (colours, fonts, corners, width apply site-wide), per-page SEO, phone/tablet/desktop preview.
- AI tab in the editor: type "make the heading bigger and change the button text to Order now" - the page updates live; Ctrl+Z undoes; Save stores it.
- Section locking: click a section, press "Lock section", the AI never touches it (protected on the server and in the browser).
- Media library: upload pictures/videos straight to R2 within plan limits.
- Custom domains on paid plans with the driver you picked.
- Their own tracking code slots (site-wide and per page) for Meta/TikTok/Google tags.

## Protecting yourself

- **Pause a site**: Admin, Websites, Pause. **Pause all AI**: AI Settings kill switch - customers keep working, only AI refuses.
- **Wrong model eating money**: set its credit cost higher or deactivate the model; roles fall back automatically.
- **Spend control**: the caps block new calls when estimated spend would pass them; the AI Usage screen shows the real numbers.
- **Backups**: same as before - database dump plus files. The static cache in `storage/app/static-sites` can be deleted safely; publishing again rebuilds it.

## What is NOT in this batch

Store checkout, bookings, courses, catalog importer, funnels, invoices, flyer/video makers, storefront chat widget (Batch B), support system/blog admin/security hardening (Batch C). The AI roles, feature toggles and plan limits for Batch B are already registered, so you can pre-sell and tick features now if you want.

## Batch B: what your customers can do now

- **Shop**: products (with size/colour options and stock), delivery areas with fees, discount codes, orders dashboard with invoice PDFs and CSV. They connect their OWN Paystack or Flutterwave key in Store settings (encrypted at rest) or skip online payment entirely with bank transfer, pay on delivery and WhatsApp ordering. Money always lands in THEIR account.
- **Bookings**: services with durations and deposits, weekly hours, closed dates, time zone. Reminders email buyers a day and an hour before (your hourly cron now also runs `pagezo:booking-reminders` - no new cron line needed).
- **Courses**: lessons (text, video, downloads), free previews, drip release, progress, numbered certificates. Students get accounts on the seller site; buyers of a paid course are enrolled and emailed automatically.
- **Protected downloads**: `/d/{token}` links that expire and count downloads (defaults: 30 days, 3 downloads; per file). Digital products pick their file in the product form.
- **AI studio**: flyers (square or WhatsApp Status), ad copy for Instagram/TikTok/WhatsApp/Facebook, promo videos (queued; a few minutes; uses `video_promo` limits). Copy/flyers use the site's real product names and prices; prompts forbid invented reviews and statistics.
- **Catalog importer**: caption text or up to 8 photos in, editable product list out, nothing saved until confirmed (products land hidden for review).
- **Assistant widget**: toggle in Store settings; answers from the real catalog; counts against `storefront_chat_messages_month`.

## Protecting yourself (Batch B additions)

- The AI Usage screen now also shows storefront chats, studio jobs and catalog imports per role, so a runaway customer is visible in one place.
- Promo videos are the expensive calls (about $0.20-0.30 each). Keep `promo_videos_month` low on Starter, and the daily USD cap does the rest.
- Storefront chat is cheapest (1 credit/message) and self-disables for the customer when their messages run out - no embarrassing hard errors for buyers.

## Batch C: the finishing layer

- **Reviews are buyer-only**: review links ride along in paid-order emails. Sellers publish/reject in Reviews; the shop shows up to 3 published reviews in the buy modal. Nothing can post a review without having paid.
- **Support inbox**: the contact form on each site becomes tickets. Sellers reply by email; you see every site's inbox under Admin, Support tickets and can reply, assign or close. Permissions gate it all.
- **Newsletters**: sellers collect subscribers from their site forms (limit `email_subscribers`) and send campaigns through Brevo with one-click unsubscribe. Warn sellers: only message people who opted in.
- **Platform content**: blog posts and careers jobs get proper admin screens (your permissions `blog.manage` / `careers.manage`).
- **Oversight**: Admin, Orders / Bookings now show every shop's activity with CSV export for reports.
