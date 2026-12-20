# Local setup (Windows + XAMPP)

The full step-by-step for first install lives in the README (section 3). This file is the shorter daily reference, updated for Batch A.

## One-time (already done? skip)

1. `composer create-project laravel/laravel pagezo` then `composer require laravel/socialite pragmarx/google2fa bacon/bacon-qr-code aws/aws-sdk-php barryvdh/laravel-dompdf`
2. Unzip the phase zip over the project, Replace all.
3. phpMyAdmin: create database `pagezo` (utf8mb4_unicode_ci).
4. Copy `.env.example` to `.env` and set:
   ```
   APP_ENV=local
   APP_URL=http://pagezo.test
   PAGEZO_DOMAINS=pagezo.test
   PAGEZO_ADMIN_HOST=admin.pagezo.test
   PAGEZO_SCHEME=http
   QUEUE_CONNECTION=sync
   MAIL_MAILER=log
   ```
5. `php artisan key:generate` and `php artisan migrate --seed`
6. XAMPP vhost with `ServerAlias *.pagezo.test`, hosts file entries, `php artisan pagezo:make-super-admin you@example.com "Your Name"`.

## After unzipping a new phase zip

```
php artisan migrate --force
php artisan config:clear
php artisan db:seed --class=AiModelsSeeder        (Batch A, only if AI models are missing)
php artisan db:seed --class=SiteTemplatesSeeder   (Batch A, only if templates are missing)
php artisan test
```

## Batch A extras on your computer

- **Editor**: nothing to install. GrapesJS ships in `public/vendor/grapesjs/`. If you ever want a newer version, download `grapes.min.js` and `grapes.min.css` from the GrapesJS release and overwrite those two files.
- **Try the AI**: put one key in Admin, AI Settings (OpenAI is the cheapest to start), open Admin, AI Models, press Test on a model, then log in as a customer, create a site and press "Build my site".
- **Local domains**: the editor and published sites run on `demo.pagezo.test`-style hosts; add any slug you test with to your hosts file (or use Acrylic's wildcard).

## Cron on your computer (optional)

Not needed with `QUEUE_CONNECTION=sync`. If you switched to `database`, run `php artisan queue:work` in a second window.

## Batch B on your computer

- `php artisan migrate --force` (adds 13 commerce tables). No new packages.
- Try the full loop: create a site, add the "Store (live products)" section, add a product, connect a Paystack TEST key (sk_test_...), publish, open `slug.pagezo.test` in a private window, buy with the test card 4084 0840 8408 4081, then watch the order turn paid and the emails (log mailer) appear.
- Booking loop: add a service, add the "Booking" section, publish, pick a slot in a private window. Deposits need the same test key.
- Studio loop: `php artisan queue:work` in a second window (videos) or use `QUEUE_CONNECTION=sync` (blocks; fine for flyers/copy only).

## Batch C on your computer

- `php artisan migrate --force` (5 tables + `review_token`). No new packages.
- Loop test: buy a product with the Paystack test card, open the review link from the logged email, submit a review, publish it in the seller dashboard, open the shop in a private window and see the stars in the buy modal.
- Support loop: turn on "with form" on a Contact section (editor), submit from the published site, answer from the seller dashboard, then see it in Admin, Support tickets.
- Newsletter loop: subscribe via the contact form checkbox or the sign-up block, import a few emails, send a campaign (log mailer writes them out).
