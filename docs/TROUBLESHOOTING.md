# Troubleshooting

Phase 1 problems keep their fixes (README section 7). These are the Batch A additions.

## Sites and publishing

| What you see | Likely cause | Fix |
|---|---|---|
| Customer site shows "This website is not available" | site not published, or paused by admin | Customer: press Publish. Admin: Websites, Resume. |
| Published page does not show an edit you just made | static cache is stale | Save the page again (the cache refreshes on save). If it still shows old: delete `storage/app/static-sites/{host}` and press Publish again. |
| Subdomain answers but custom domain does not | domain not verified, DNS wrong | Customer site page: press Check. Verify the TXT `_pagezo.domain` and the A/CNAME. Give DNS 5-15 minutes. |
| Domain verified but no padlock | SSL still issuing (Cloudflare for SaaS) | Wait a few minutes and press Check again. Status shows on the domain row. |
| 404 on a slug that should exist | page status is draft | The page list in the customer dashboard shows status; publish the site or set the page live by publishing. |
| Editor shows "could not load the page preview" | session expired or storage not writable | Log in again; check `storage` permissions (755/775). |

## Editor

| What you see | Likely cause | Fix |
|---|---|---|
| Editor canvas blank | old cache of `builder.js` | Hard refresh (Ctrl+F5). |
| Sections panel empty | GrapesJS files missing | Check `public/vendor/grapesjs/grapes.min.js` exists (upload it from the zip). |
| Save button spins forever | PHP body size limit | Raise `post_max_size` and `upload_max_filesize` in MultiPHP INI Editor (64M is plenty). |
| Undo does nothing | focus was in a form field | Click inside the page canvas first, then Ctrl+Z or the Undo button. |

## AI

| What you see | Likely cause | Fix |
|---|---|---|
| "No AI model is assigned to..." | role has no model | Admin, AI Models: assign primary (or run the seeder). |
| "No API key saved for..." | key missing | Admin, AI Settings: paste the key, Save. |
| Test fails with 401/invalid key | key wrong or revoked | Re-paste the key; check you used the right provider row. |
| "You have used all your AI credits" | plan limit reached | Customer upgrades, or Admin, Plans: raise `ai_credits_month`. |
| "The platform has reached its AI spending limit" | daily/monthly USD cap hit | Admin, AI Settings: raise caps or wait for the day/month to roll. |
| "AI is switched off right now" | kill switch on | Admin, AI Settings: untick Global AI kill switch. |
| Site build returns strange/garbled pages | model too weak for JSON | Assign a stronger primary to `site_builder` (DeepSeek Chat or GPT-4o-mini), then rebuild. |
| Editor AI answers but nothing changes on the page | all ops targeted locked sections, or selectors did not match | Unlock the section or rephrase; ask again clicking inside the section first. |
| Customer charged but call failed | should not happen | It auto-refunds: the row in Admin, AI Usage shows status failed with credits_spent 0. If a row says success with no result, send me the row. |

## Media

| What you see | Likely cause | Fix |
|---|---|---|
| "Media storage (R2) is not connected" | R2 not set up | README section 12: R2 keys + public URL in `.env`, then Admin, Settings, Test R2. |
| "Your media storage is full" | plan `storage_mb` reached | Customer deletes files in the editor Media tab or upgrades. |
| Upload "did not arrive" | CORS on the bucket | R2 bucket CORS must allow the editor origin (README section 12). |

## Still stuck?

Send me: the exact message, one line from `storage/logs/laravel.log`, and (for AI) one row from Admin, AI Usage.

## Batch B: store, bookings, courses, studio

| What you see | Likely cause | Fix |
|---|---|---|
| "Payment could not start" at checkout | seller key missing/invalid, or provider rejected the currency | Seller checks Store settings key; Paystack test keys only work with test-mode prices. The exact provider message is in the log. |
| Paid but order still "pending" | webhook never arrived or signature mismatch | Check the seller configured the webhook URL in their provider dashboard; verify with a manual "Mark paid" (safe: markPaid runs once). |
| Two buyers got the same slot | should not happen (slot locked in a transaction) | If you ever see it, send me the two booking rows; check MySQL isolation level is default. |
| Booking times look shifted | site time zone rule wrong | Seller: Bookings, Availability, time zone (e.g. Africa/Lagos). |
| Video stuck on "working..." | queue worker not running, or Replicate job failed | On cPanel confirm the cron/worker runs; check Admin, AI Usage for a failed video row (auto-refund). |
| Flyer/copy button spins then errors | provider key for that role missing | Admin, AI Models: assign + Test the role the error names. |
| Student cannot sign in | account is per-site | Students sign in on the SELLER site (site.domain/login), never on pagezo.app. |
| Download link says expired | 30 days or 3 downloads used | Seller re-issues by marking the order paid again is not possible (once-guard); future: re-issue button in Batch C. Meanwhile the seller can email a fresh file. |
| Course lesson "Locked" | drip release schedule | That is the seller's drip setting; student unlocks after N x drip days from enrolment. |

## Batch C: reviews, tickets, newsletters

| What you see | Likely cause | Fix |
|---|---|---|
| Buyer says the review link does not work | order not marked paid, or already reviewed | Only paid orders get working links; one review per order. |
| Review not visible on the shop | seller has not published it | Seller: Reviews, Publish. |
| Contact form silent | `forms` feature off for that plan, or mail queue stuck | Feature Manager; check the queue worker and Admin, AI Usage is unrelated - email failures land in storage/logs/laravel.log. |
| Campaign not arriving | Brevo rate limit or invalid addresses | Check the campaign row (recipients) and Brevo dashboard; resend is safe. |
| Unsubscribe link 404 | host mismatch | The link points at the platform domain `/s/{site}/unsubscribe/{id}` - it works on any host; if it 404s, clear config cache. |
