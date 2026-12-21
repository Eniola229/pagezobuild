<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\App;
use App\Http\Controllers\Auth;
use App\Http\Controllers\Billing\BachsWebhookController;
use App\Http\Controllers\ConsentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PrimaryRedirectController;
use App\Http\Controllers\Site;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\CaptureClickIds;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Order matters
|--------------------------------------------------------------------------
| 1. admin host        (PAGEZO_ADMIN_HOST)
| 2. platform domains  (PAGEZO_DOMAINS): marketing site and user dashboard
| 3. everything else   (free subdomains and custom domains) -> SiteController
*/

        Route::post('/webhooks/bachs/platform', BachsWebhookController::class)->name('webhooks.bachs');

// 1. Admin panel ---------------------------------------------------------
Route::domain(config('pagezo.admin_host'))
    ->middleware(['web', 'admin.access'])
    ->name('admin.')
    ->group(function () {
        Route::get('/robots.txt', fn () => response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain']))->name('robots');

        // Public (no session yet)
        Route::middleware('guest:admin')->group(function () {
            Route::get('/login', [Admin\AuthController::class, 'create'])->name('login');
            Route::post('/login', [Admin\AuthController::class, 'store'])->middleware('throttle:login');
            Route::get('/forgot-password', [Admin\AuthController::class, 'forgot'])->name('password.request');
            Route::post('/forgot-password', [Admin\AuthController::class, 'sendReset'])->middleware('throttle:password-reset')->name('password.email');
            Route::get('/reset-password/{token}', [Admin\AuthController::class, 'resetForm'])->name('password.reset');
            Route::post('/reset-password', [Admin\AuthController::class, 'reset'])->name('password.update');

            Route::get('/two-factor', [Admin\AuthController::class, 'challenge'])->name('2fa.challenge');
            Route::post('/two-factor', [Admin\AuthController::class, 'verify'])->middleware('throttle:two-factor')->name('2fa.verify');
            Route::get('/two-factor/setup', [Admin\AuthController::class, 'setup'])->name('2fa.setup');
            Route::post('/two-factor/setup', [Admin\AuthController::class, 'confirmSetup'])->middleware('throttle:two-factor')->name('2fa.confirm');

            Route::get('/invite/{token}', [Admin\InvitationController::class, 'show'])->name('invite.show');
            Route::post('/invite/{token}', [Admin\InvitationController::class, 'accept'])->name('invite.accept');
        });

        // Signed-in admins
        Route::middleware('auth:admin')->group(function () {
            Route::post('/logout', [Admin\AuthController::class, 'destroy'])->name('logout');
            Route::get('/', Admin\DashboardController::class)->name('dashboard');
            Route::get('/recovery-codes', [Admin\AuthController::class, 'recovery'])->name('2fa.recovery');

            Route::get('/customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
            Route::get('/customers/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');
            Route::post('/customers/{customer}/suspend', [Admin\CustomerController::class, 'suspend'])->name('customers.suspend');
            Route::post('/customers/{customer}/reactivate', [Admin\CustomerController::class, 'reactivate'])->name('customers.reactivate');
            Route::post('/customers/{customer}/plan', [Admin\CustomerController::class, 'grantPlan'])->name('customers.plan');
            Route::post('/customers/{customer}/extend-trial', [Admin\CustomerController::class, 'extendTrial'])->name('customers.trial');
            Route::post('/customers/{customer}/overrides', [Admin\CustomerController::class, 'storeOverride'])->name('customers.overrides.store');
            Route::delete('/customers/{customer}/overrides/{override}', [Admin\CustomerController::class, 'destroyOverride'])->name('customers.overrides.destroy');
            Route::post('/customers/{customer}/impersonate', [Admin\CustomerController::class, 'impersonate'])->name('customers.impersonate');

            Route::get('/team', [Admin\TeamController::class, 'index'])->name('team.index');
            Route::get('/team/invite', [Admin\TeamController::class, 'create'])->name('team.create');
            Route::post('/team/invite', [Admin\TeamController::class, 'store'])->name('team.store');
            Route::post('/team/invitations/{invitation}/resend', [Admin\TeamController::class, 'resend'])->name('team.resend');
            Route::delete('/team/invitations/{invitation}', [Admin\TeamController::class, 'revoke'])->name('team.revoke');
            Route::get('/team/{admin}/edit', [Admin\TeamController::class, 'edit'])->name('team.edit');
            Route::put('/team/{admin}', [Admin\TeamController::class, 'update'])->name('team.update');
            Route::post('/team/{admin}/suspend', [Admin\TeamController::class, 'suspend'])->name('team.suspend');
            Route::post('/team/{admin}/reactivate', [Admin\TeamController::class, 'reactivate'])->name('team.reactivate');
            Route::post('/team/{admin}/logout-everywhere', [Admin\TeamController::class, 'forceLogout'])->name('team.logout');
            Route::post('/team/{admin}/reset-2fa', [Admin\TeamController::class, 'resetTwoFactor'])->name('team.reset2fa');

            Route::get('/roles', [Admin\RoleController::class, 'index'])->name('roles.index');
            Route::post('/roles', [Admin\RoleController::class, 'store'])->name('roles.store');
            Route::put('/roles', [Admin\RoleController::class, 'update'])->name('roles.update');
            Route::delete('/roles/{role}', [Admin\RoleController::class, 'destroy'])->name('roles.destroy');

            Route::get('/audit-log', [Admin\AuditController::class, 'index'])->name('audit.index');

            // Plans, features, coupons
            Route::get('/plans', [Admin\PlanController::class, 'index'])->name('plans.index');
            Route::get('/plans/create', [Admin\PlanController::class, 'create'])->name('plans.create');
            Route::post('/plans', [Admin\PlanController::class, 'store'])->name('plans.store');
            Route::get('/plans/{plan}/edit', [Admin\PlanController::class, 'edit'])->name('plans.edit');
            Route::put('/plans/{plan}', [Admin\PlanController::class, 'update'])->name('plans.update');
            Route::delete('/plans/{plan}', [Admin\PlanController::class, 'destroy'])->name('plans.destroy');
            Route::get('/features', [Admin\FeatureController::class, 'index'])->name('features.index');
            Route::put('/features', [Admin\FeatureController::class, 'update'])->name('features.update');
            Route::get('/coupons', [Admin\CouponController::class, 'index'])->name('coupons.index');
            Route::get('/coupons/create', [Admin\CouponController::class, 'create'])->name('coupons.create');
            Route::post('/coupons', [Admin\CouponController::class, 'store'])->name('coupons.store');
            Route::get('/coupons/{coupon}/edit', [Admin\CouponController::class, 'edit'])->name('coupons.edit');
            Route::put('/coupons/{coupon}', [Admin\CouponController::class, 'update'])->name('coupons.update');
            Route::delete('/coupons/{coupon}', [Admin\CouponController::class, 'destroy'])->name('coupons.destroy');

            // Payments
            Route::get('/subscriptions', [Admin\PaymentController::class, 'subscriptions'])->name('subscriptions.index');
            Route::get('/payments', [Admin\PaymentController::class, 'payments'])->name('payments.index');
            Route::post('/payments/{invoice}/refund', [Admin\PaymentController::class, 'refund'])->name('payments.refund');
            Route::get('/system', [Admin\SystemController::class, 'health'])->name('system.health');
            Route::get('/system/updates', [Admin\SystemController::class, 'updates'])->name('system.updates');
            Route::post('/system/updates', [Admin\SystemController::class, 'apply'])->name('system.apply');
            Route::post('/system/cache', [Admin\SystemController::class, 'clearCache'])->name('system.cache');
            Route::post('/system/cron-token', [Admin\SystemController::class, 'newCronToken'])->name('system.cron-token');
            Route::get('/webhooks', [Admin\WebhookLogController::class, 'index'])->name('webhooks.index');
            Route::get('/webhooks/{event}', [Admin\WebhookLogController::class, 'show'])->name('webhooks.show');
            Route::post('/webhooks/{event}/retry', [Admin\WebhookLogController::class, 'retry'])->name('webhooks.retry');

            // Tracking, legal, settings, branding, media
            Route::get('/tracking', [Admin\TrackingAdminController::class, 'index'])->name('tracking.index');
            Route::put('/tracking', [Admin\TrackingAdminController::class, 'update'])->name('tracking.update');
            Route::post('/tracking/test', [Admin\TrackingAdminController::class, 'test'])->name('tracking.test');
            Route::post('/tracking/retry', [Admin\TrackingAdminController::class, 'retryFailed'])->name('tracking.retry');
            Route::get('/legal', [Admin\LegalAdminController::class, 'index'])->name('legal.index');
            Route::get('/legal/{document}', [Admin\LegalAdminController::class, 'edit'])->name('legal.edit');
            Route::post('/legal/{document}', [Admin\LegalAdminController::class, 'store'])->name('legal.store');
            Route::post('/legal/{document}/versions/{version}/publish', [Admin\LegalAdminController::class, 'publish'])->name('legal.publish');
            Route::get('/settings', [Admin\SettingsController::class, 'index'])->name('settings.index');
            Route::put('/settings/company', [Admin\SettingsController::class, 'company'])->name('settings.company');
            Route::post('/settings/rates', [Admin\SettingsController::class, 'fetchRates'])->name('settings.rates');
            Route::post('/settings/r2-test', [Admin\SettingsController::class, 'testR2'])->name('settings.r2');
            Route::get('/branding', [Admin\BrandingController::class, 'edit'])->name('branding.edit');
            Route::put('/branding', [Admin\BrandingController::class, 'update'])->name('branding.update');
            Route::get('/media', [Admin\MarketingMediaController::class, 'index'])->name('media.index');
            Route::post('/media/presign', [Admin\MarketingMediaController::class, 'presign'])->name('media.presign');
            Route::post('/media/complete', [Admin\MarketingMediaController::class, 'complete'])->name('media.complete');
            Route::post('/media/reset', [Admin\MarketingMediaController::class, 'reset'])->name('media.reset');
            Route::post('/media/{asset}/restore', [Admin\MarketingMediaController::class, 'restore'])->name('media.restore');

            // Websites (Phase 2)
            Route::get('/websites', [Admin\WebsiteAdminController::class, 'index'])->name('websites.index');
            Route::post('/websites/{site}/suspend', [Admin\WebsiteAdminController::class, 'suspend'])->name('websites.suspend');
            Route::post('/websites/{site}/resume', [Admin\WebsiteAdminController::class, 'resume'])->name('websites.resume');
            Route::delete('/websites/{site}', [Admin\WebsiteAdminController::class, 'destroy'])->name('websites.destroy');

            // AI (Phase 3)
            Route::get('/ai/models', [Admin\AiModelController::class, 'index'])->name('ai.models');
            Route::post('/ai/models', [Admin\AiModelController::class, 'store'])->name('ai.models.store');
            Route::put('/ai/models/{model}', [Admin\AiModelController::class, 'update'])->name('ai.models.update');
            Route::delete('/ai/models/{model}', [Admin\AiModelController::class, 'destroy'])->name('ai.models.destroy');
            Route::post('/ai/models/{model}/test', [Admin\AiModelController::class, 'test'])->name('ai.models.test');
            Route::post('/ai/roles/{role}', [Admin\AiModelController::class, 'assignRole'])->name('ai.roles.assign');
            Route::get('/ai/settings', [Admin\AiSettingsController::class, 'index'])->name('ai.settings');
            Route::put('/ai/settings', [Admin\AiSettingsController::class, 'update'])->name('ai.settings.update');
            Route::get('/ai/usage', [Admin\AiUsageController::class, 'index'])->name('ai.usage');
            Route::get('/ai/skills', [Admin\AiSkillController::class, 'index'])->name('ai.skills');
            Route::post('/ai/skills', [Admin\AiSkillController::class, 'store'])->name('ai.skills.store');
            Route::put('/ai/skills/{skill}', [Admin\AiSkillController::class, 'update'])->name('ai.skills.update');
            Route::post('/ai/skills/{skill}/reset', [Admin\AiSkillController::class, 'reset'])->name('ai.skills.reset');
            Route::delete('/ai/skills/{skill}', [Admin\AiSkillController::class, 'destroy'])->name('ai.skills.destroy');

            // Commerce oversight + support + platform content (Batch C)
            Route::get('/commerce/orders', [Admin\AdminCommerceController::class, 'orders'])->name('commerce.orders');
            Route::get('/commerce/orders/export', [Admin\AdminCommerceController::class, 'ordersCsv'])->name('commerce.orders.csv');
            Route::get('/commerce/bookings', [Admin\AdminCommerceController::class, 'bookings'])->name('commerce.bookings');
            // Platform support (user <-> agents). Defined in routes/support-admin.php.
            require base_path('routes/support-admin.php');
            Route::get('/content/blog', [Admin\AdminContentController::class, 'blogIndex'])->name('content.blog');
            Route::post('/content/blog', [Admin\AdminContentController::class, 'blogStore'])->name('content.blog.store');
            Route::get('/content/blog/{post}/edit', [Admin\AdminContentController::class, 'blogEdit'])->name('content.blog.edit');
            Route::post('/content/blog/{post}', [Admin\AdminContentController::class, 'blogUpdate'])->name('content.blog.update');
            Route::delete('/content/blog/{post}', [Admin\AdminContentController::class, 'blogDestroy'])->name('content.blog.destroy');
            Route::post('/content/blog/{post}/newsletter/preview', [Admin\AdminNewsletterController::class, 'preview'])->name('content.blog.newsletter.preview');
            Route::post('/content/blog/{post}/newsletter/test', [Admin\AdminNewsletterController::class, 'test'])->name('content.blog.newsletter.test');
            Route::post('/content/blog/{post}/newsletter/send', [Admin\AdminNewsletterController::class, 'send'])->name('content.blog.newsletter.send');
            Route::post('/content/newsletter/{campaign}/retry', [Admin\AdminNewsletterController::class, 'retry'])->name('content.newsletter.retry');
            Route::get('/content/careers', [Admin\AdminContentController::class, 'careersIndex'])->name('content.careers');
            Route::post('/content/careers', [Admin\AdminContentController::class, 'careerStore'])->name('content.careers.store');
            Route::post('/content/careers/{career}', [Admin\AdminContentController::class, 'careerUpdate'])->name('content.careers.update');
            Route::delete('/content/careers/{career}', [Admin\AdminContentController::class, 'careerDestroy'])->name('content.careers.destroy');
            Route::post('/content/blog/presign', [Admin\AdminContentController::class, 'bodyPresign'])->name('content.blog.presign');   
            Route::post('/content/blog/complete', [Admin\AdminContentController::class, 'bodyComplete'])->name('content.blog.complete');

            // Templates
            Route::get('/templates', [Admin\TemplateController::class, 'index'])->name('templates.index');
            Route::get('/templates/create', [Admin\TemplateController::class, 'create'])->name('templates.create');
            Route::post('/templates', [Admin\TemplateController::class, 'store'])->name('templates.store');
            Route::get('/templates/{template}/edit', [Admin\TemplateController::class, 'edit'])->name('templates.edit');
            Route::put('/templates/{template}', [Admin\TemplateController::class, 'update'])->name('templates.update');
            Route::delete('/templates/{template}', [Admin\TemplateController::class, 'destroy'])->name('templates.destroy');
            Route::post('/templates/{template}/toggle', [Admin\TemplateController::class, 'toggle'])->name('templates.toggle');

            // Preview media upload (presign → browser PUT to R2 → complete)
            Route::post('/templates/presign', [Admin\TemplateController::class, 'previewPresign'])->name('templates.preview.presign');
            Route::post('/templates/complete', [Admin\TemplateController::class, 'previewComplete'])->name('templates.preview.complete');
        });
    });

// 2. Marketing site and user dashboard, on the primary domain -------------
Route::domain(config('pagezo.primary_domain'))
    ->group(function () {
        // Webhooks: no session, no CSRF. Signature is checked inside.
        // First-run setup (no session, no database until it migrates; locks itself when done).
        Route::get('/setup', [\App\Http\Controllers\SetupController::class, 'show']);
        Route::post('/setup/run', [\App\Http\Controllers\SetupController::class, 'run']);
        Route::post('/setup/admin', [\App\Http\Controllers\SetupController::class, 'admin']);

        Route::get('/_cron/{token}', [Admin\SystemController::class, 'cron'])->middleware('throttle:30,1')->name('system.cron');

        Route::middleware(['web', CaptureClickIds::class])->group(function () {
            Route::get('/', HomeController::class)->name('home');
            Route::get('/features', [Site\PageController::class, 'features'])->name('features');
            Route::get('/features/{slug}', [Site\PageController::class, 'feature'])->name('feature');
            Route::get('/pricing', [Site\PageController::class, 'pricing'])->name('pricing');
            Route::get('/templates', [Site\PageController::class, 'templates'])->name('templates');
            Route::get('/templates/{key}/preview', [Site\PageController::class, 'templatePreview'])->name('templates.preview');
            Route::get('/blog', [Site\PageController::class, 'blog'])->name('blog');
            Route::get('/blog/{slug}', [Site\PageController::class, 'post'])->name('blog.post');
            Route::get('/careers', [Site\PageController::class, 'careers'])->name('careers');
            Route::get('/careers/{slug}', [Site\PageController::class, 'career'])->name('careers.show');
            Route::get('/help', [Site\PageController::class, 'help'])->name('help');
            Route::get('/help/{slug}', [Site\PageController::class, 'helpArticle'])->name('help.article');
            Route::get('/legal/{slug}', [Site\PageController::class, 'legal'])->name('legal');
            Route::get('/contact', [Site\ContactController::class, 'show'])->name('contact');
            Route::post('/contact', [Site\ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');
            Route::get('/robots.txt', [Site\PageController::class, 'robots'])->name('robots');
            Route::get('/sitemap.xml', [Site\PageController::class, 'sitemap'])->name('sitemap');
            Route::get('/llms.txt', [Site\PageController::class, 'llms'])->name('llms');
            Route::get('/llms-full.txt', [Site\PageController::class, 'llmsFull'])->name('llms.full');
            Route::post('/consent', [ConsentController::class, 'store'])->middleware('throttle:30,1')->name('consent.store');

            Route::get('/impersonate/{token}', [ImpersonationController::class, 'start'])->name('impersonate.start');
            Route::post('/impersonate-exit', [ImpersonationController::class, 'exit'])->name('impersonate.exit');

            Route::middleware('guest:web')->group(function () {
                Route::get('/register', [Auth\RegisterController::class, 'create'])->name('register');
                Route::post('/register', [Auth\RegisterController::class, 'store'])->middleware('throttle:register');
                Route::get('/login', [Auth\LoginController::class, 'create'])->name('login');
                Route::post('/login', [Auth\LoginController::class, 'store'])->middleware('throttle:login');
                Route::get('/forgot-password', [Auth\PasswordResetController::class, 'request'])->name('password.request');
                Route::post('/forgot-password', [Auth\PasswordResetController::class, 'email'])->middleware('throttle:password-reset')->name('password.email');
                Route::get('/reset-password/{token}', [Auth\PasswordResetController::class, 'reset'])->name('password.reset');
                Route::post('/reset-password', [Auth\PasswordResetController::class, 'update'])->name('password.update');
                Route::get('/auth/google', [Auth\GoogleController::class, 'redirect'])->name('google.redirect');
                Route::get('/auth/google/callback', [Auth\GoogleController::class, 'callback'])->name('google.callback');
            });

            // Newsletter unsubscribe (signed links from emails) + opt-in preference
            Route::middleware('signed:relative')->group(function () {
                Route::get('newsletter/unsubscribe/{user}', [NewsletterController::class, 'show'])->name('newsletter.unsubscribe');
                Route::post('newsletter/unsubscribe/{user}', [NewsletterController::class, 'unsubscribe']);
                // One-click "turn off notification emails" from the footer of notification emails.
                Route::match(['get', 'post'], 'notifications/unsubscribe/{user}', [App\NotificationController::class, 'emailOff'])->name('notifications.unsubscribe');
            });

            Route::middleware(['auth:web', 'not.suspended'])->group(function () {
                Route::post('/logout', [Auth\LoginController::class, 'destroy'])->name('logout');

                Route::get('/verify-email', [Auth\VerifyEmailController::class, 'notice'])->name('verification.notice');
                Route::get('/verify-email/{id}/{hash}', [Auth\VerifyEmailController::class, 'verify'])
                    ->middleware(['signed', 'throttle:6,1'])
                    ->name('verification.verify');
                Route::post('/verify-email/resend', [Auth\VerifyEmailController::class, 'resend'])
                    ->middleware('throttle:6,1')
                    ->name('verification.send');

                Route::post('account/newsletter', [NewsletterController::class, 'preference'])->name('newsletter.preference');

                Route::prefix('app')->name('app.')->middleware('verified', 'plan.chosen')->group(function () {
                     Route::get('/choose-plan', [App\PlanChoiceController::class, 'show'])->name('plans.choose');
                    Route::post('/choose-plan/free', [App\PlanChoiceController::class, 'free'])->name('plans.free');

        // Support pop-up and My support (user <-> agents). Defined in routes/support-app.php.
        require base_path('routes/support-app.php');
                    Route::get('/', App\DashboardController::class)->name('dashboard');

                    // Notifications: the bell, the list, browser push and switches.
                    Route::get('/notifications', [App\NotificationController::class, 'index'])->name('notifications');
                    Route::get('/notifications/feed', [App\NotificationController::class, 'feed'])->middleware('throttle:120,1')->name('notifications.feed');
                    Route::post('/notifications/read-all', [App\NotificationController::class, 'readAll'])->name('notifications.read-all');
                    Route::post('/notifications/settings', [App\NotificationController::class, 'settings'])->name('notifications.settings');
                    Route::post('/notifications/push/subscribe', [App\NotificationController::class, 'subscribe'])->middleware('throttle:30,1')->name('notifications.push.subscribe');
                    Route::post('/notifications/push/unsubscribe', [App\NotificationController::class, 'unsubscribe'])->name('notifications.push.unsubscribe');
                    Route::post('/notifications/{id}/read', [App\NotificationController::class, 'read'])->name('notifications.read');
                    Route::get('/notifications/{id}/go', [App\NotificationController::class, 'go'])->name('notifications.go');
                    // Asset picker (pictures, videos and files, not tied to one website)
                    Route::get('/download/{kind}/{id}', [App\LibraryController::class, 'download'])->name('download');
                    Route::get('/assets', [App\UserAssetController::class, 'index'])->name('assets.index');
                    Route::post('/assets/presign', [App\UserAssetController::class, 'presign'])->middleware('throttle:60,1')->name('assets.presign');
                    Route::post('/assets/complete', [App\UserAssetController::class, 'complete'])->middleware('throttle:60,1')->name('assets.complete');
                    Route::get('/assets/files', [App\UserAssetController::class, 'files'])->name('assets.files');
                    Route::post('/assets/files/presign', [App\UserAssetController::class, 'filePresign'])->middleware('throttle:60,1')->name('assets.files.presign');
                    Route::post('/assets/files/complete', [App\UserAssetController::class, 'fileComplete'])->middleware('throttle:60,1')->name('assets.files.complete');
                    Route::get('/profile', [App\ProfileController::class, 'show'])->name('profile');
                    Route::put('/profile', [App\ProfileController::class, 'update'])->name('profile.update');
                    Route::put('/profile/password', [App\ProfileController::class, 'password'])->name('profile.password');

                    // Sites (Phase 2)
                    Route::get('/sites', [App\SitesController::class, 'index'])->name('sites.index');
                    Route::post('/sites', [App\SitesController::class, 'store'])->name('sites.store');
                    Route::get('/sites/{site}', [App\SitesController::class, 'show'])->name('sites.show');
                    Route::put('/sites/{site}', [App\SitesController::class, 'update'])->name('sites.update');
                    Route::delete('/sites/{site}', [App\SitesController::class, 'destroy'])->name('sites.destroy');
                    Route::post('/sites/{site}/publish', [App\SitesController::class, 'publish'])->name('sites.publish');
                    Route::post('/sites/{site}/unpublish', [App\SitesController::class, 'unpublish'])->name('sites.unpublish');
                    Route::post('/sites/{site}/template', [App\SitesController::class, 'applyTemplate'])->name('sites.template');

                    // Pages and the editor
                    Route::get('/sites/{site}/pages', [App\SitePagesController::class, 'index'])->name('sites.pages');
                    Route::post('/sites/{site}/pages', [App\SitePagesController::class, 'store'])->name('sites.pages.store');
                    Route::get('/sites/{site}/pages/{page}/editor', [App\SitePagesController::class, 'editor'])->name('sites.editor');
                    Route::put('/sites/{site}/pages/{page}', [App\SitePagesController::class, 'update'])->name('sites.pages.update');
                    Route::delete('/sites/{site}/pages/{page}', [App\SitePagesController::class, 'destroy'])->name('sites.pages.destroy');
                    Route::get('/sites/{site}/pages/{page}/preview', [App\SitePagesController::class, 'preview'])->name('sites.pages.preview');

                    // AI
                    Route::post('/sites/{site}/ai/generate', [App\SiteAiController::class, 'generate'])->middleware('throttle:10,1')->name('sites.ai.generate');
                    Route::get('/sites/{site}/ai/messages', [App\SiteAiController::class, 'messages'])->middleware('throttle:120,1')->name('sites.ai.messages');
                    Route::post('/sites/{site}/ai/messages', [App\SiteAiController::class, 'send'])->middleware('throttle:20,1')->name('sites.ai.send');
                    Route::post('/sites/{site}/ai/messages/{message}/undo', [App\SiteAiController::class, 'undo'])->middleware('throttle:20,1')->name('sites.ai.undo');
                    Route::post('/sites/{site}/pages/{page}/ai', [App\SiteAiController::class, 'chat'])->middleware('throttle:30,1')->name('sites.ai.chat');

                    // Media library (browser uploads straight to R2)
                    Route::get('/sites/{site}/media', [App\SiteMediaController::class, 'index'])->name('sites.media.index');
                    Route::post('/sites/{site}/media/presign', [App\SiteMediaController::class, 'presign'])->name('sites.media.presign');
                    Route::post('/sites/{site}/media/complete', [App\SiteMediaController::class, 'complete'])->name('sites.media.complete');
                    Route::delete('/sites/{site}/media/{media}', [App\SiteMediaController::class, 'destroy'])->name('sites.media.destroy');

                    // Custom domains
                    Route::post('/sites/{site}/domains', [App\SiteDomainsController::class, 'store'])->name('sites.domains.store');
                    Route::post('/sites/{site}/domains/{domain}/check', [App\SiteDomainsController::class, 'check'])->name('sites.domains.check');
                    Route::delete('/sites/{site}/domains/{domain}', [App\SiteDomainsController::class, 'destroy'])->name('sites.domains.destroy');

                    // Store (Batch B)
                    Route::get('/sites/{site}/shop', [App\StoreProductController::class, 'index'])->name('sites.products');
                    Route::post('/sites/{site}/products', [App\StoreProductController::class, 'store'])->name('sites.products.store');
                    Route::put('/sites/{site}/products/{product}', [App\StoreProductController::class, 'update'])->name('sites.products.update');
                    Route::delete('/sites/{site}/products/{product}', [App\StoreProductController::class, 'destroy'])->name('sites.products.destroy');
                    Route::post('/sites/{site}/categories', [App\StoreProductController::class, 'storeCategory'])->name('sites.categories.store');
                    Route::post('/sites/{site}/import/preview', [App\StoreProductController::class, 'importPreview'])->middleware('throttle:10,1')->name('sites.import.preview');
                    Route::post('/sites/{site}/import/confirm', [App\StoreProductController::class, 'importConfirm'])->middleware('throttle:10,1')->name('sites.import.confirm');

                    Route::get('/sites/{site}/orders', [App\StoreOrderController::class, 'index'])->name('sites.orders');
                    Route::get('/sites/{site}/orders/export', [App\StoreOrderController::class, 'csv'])->name('sites.orders.csv');
                    Route::post('/sites/{site}/orders/{order}/status', [App\StoreOrderController::class, 'status'])->name('sites.orders.status');
                    Route::post('/sites/{site}/orders/{order}/label', [App\StoreOrderController::class, 'label'])->middleware('throttle:20,1')->name('sites.orders.label');
                    Route::get('/sites/{site}/orders/{order}/label', [App\StoreOrderController::class, 'downloadLabel'])->name('sites.orders.label.download');
                    Route::post('/sites/{site}/orders/{order}/tracking', [App\StoreOrderController::class, 'tracking'])->name('sites.orders.tracking');
                    Route::post('/sites/{site}/orders/{order}/tracking/refresh', [App\StoreOrderController::class, 'refreshTracking'])->middleware('throttle:30,1')->name('sites.orders.tracking.refresh');
                    Route::get('/sites/{site}/orders/{order}/invoice', [App\StoreOrderController::class, 'invoice'])->name('sites.orders.invoice');

                    Route::get('/sites/{site}/store-setup', [App\StoreSetupController::class, 'edit'])->name('sites.store-setup.edit');
                    Route::put('/sites/{site}/store-setup', [App\StoreSetupController::class, 'save'])->name('sites.store-setup');
                    Route::get('/sites/{site}/email', [App\SiteEmailController::class, 'edit'])->name('sites.email.edit');
                    Route::put('/sites/{site}/email', [App\SiteEmailController::class, 'save'])->name('sites.email.save');
                    Route::post('/sites/{site}/email/test', [App\SiteEmailController::class, 'test'])->middleware('throttle:5,1')->name('sites.email.test');
                    Route::post('/sites/{site}/zones', [App\StoreSetupController::class, 'storeZone'])->name('sites.zones.store');
                    Route::delete('/sites/{site}/zones/{zone}', [App\StoreSetupController::class, 'destroyZone'])->name('sites.zones.destroy');
                    Route::post('/sites/{site}/discounts', [App\StoreSetupController::class, 'storeDiscount'])->name('sites.discounts.store');
                    Route::delete('/sites/{site}/discounts/{discount}', [App\StoreSetupController::class, 'destroyDiscount'])->name('sites.discounts.destroy');

                    // Bookings (Batch B)
                    Route::get('/sites/{site}/bookings', [App\BookingServiceController::class, 'index'])->name('sites.bookings');
                    Route::post('/sites/{site}/booking-services', [App\BookingServiceController::class, 'storeService'])->name('sites.bookings.store');
                    Route::post('/sites/{site}/booking-services/{service}', [App\BookingServiceController::class, 'updateService'])->name('sites.bookings.service');
                    Route::delete('/sites/{site}/booking-services/{service}', [App\BookingServiceController::class, 'destroyService'])->name('sites.bookings.service-destroy');
                    Route::post('/sites/{site}/booking-rules', [App\BookingServiceController::class, 'saveRules'])->name('sites.bookings.rules');
                    Route::post('/sites/{site}/bookings/{booking}/status', [App\BookingServiceController::class, 'bookingStatus'])->name('sites.bookings.status');

                    // Courses (Batch B)
                    Route::get('/sites/{site}/courses', [App\CourseController::class, 'index'])->name('sites.courses');
                    Route::post('/sites/{site}/courses', [App\CourseController::class, 'store'])->name('sites.courses.store');
                    Route::post('/sites/{site}/courses/{course}', [App\CourseController::class, 'update'])->name('sites.courses.update');
                    Route::delete('/sites/{site}/courses/{course}', [App\CourseController::class, 'destroy'])->name('sites.courses.destroy');
                    Route::post('/sites/{site}/courses/{course}/lessons', [App\CourseController::class, 'storeLesson'])->name('sites.courses.lessons.store');
                    Route::delete('/sites/{site}/courses/{course}/lessons/{lesson}', [App\CourseController::class, 'destroyLesson'])->name('sites.courses.lessons.destroy');
                    Route::post('/sites/{site}/courses/enroll', [App\CourseController::class, 'enroll'])->name('sites.courses.enroll');
                    Route::get('/sites/{site}/enrollments/{enrollment}/certificate', [App\StudioController::class, 'certificate'])->name('sites.certificate');

                    // AI studio (Batch B)
                    Route::get('/studio', [App\StudioController::class, 'hub'])->name('studio');
                    Route::post('/studio/generate/{kind}', [App\StudioController::class, 'create'])->middleware('throttle:30,1')->name('studio.create');
                    Route::post('/studio/upload', [App\StudioController::class, 'upload'])->middleware('throttle:20,1')->name('studio.upload');
                    Route::delete('/studio/items/{item}', [App\StudioController::class, 'destroyItem'])->name('studio.items.destroy');
                    Route::get('/studio/creations', [App\LibraryController::class, 'creations'])->name('creations');
                    Route::get('/my-assets', [App\LibraryController::class, 'assets'])->name('assets');
                    Route::get('/studio/recorder', [App\DemoRecorderController::class, 'show'])->name('studio.recorder');
                    Route::post('/studio/recording/presign', [App\DemoRecorderController::class, 'presign'])->middleware('throttle:20,1')->name('studio.recording.presign');
                    Route::post('/studio/recording/complete', [App\DemoRecorderController::class, 'complete'])->middleware('throttle:20,1')->name('studio.recording.complete');
                    Route::post('/studio/recording/{item}/ai-edit', [App\DemoRecorderController::class, 'aiEdit'])->middleware('throttle:6,1')->name('studio.recording.ai');
                    Route::get('/sites/{site}/studio', [App\StudioController::class, 'index'])->name('sites.studio');
                    Route::post('/sites/{site}/studio/{kind}', [App\StudioController::class, 'generate'])->middleware('throttle:30,1')->name('sites.studio.generate');
                    Route::delete('/sites/{site}/studio-items/{item}', [App\StudioController::class, 'destroy'])->name('sites.studio.destroy');

                    // Reviews, support inbox, newsletter (Batch C)
                    Route::get('/sites/{site}/donations', [App\DonationController::class, 'index'])->name('sites.donations');
                    Route::get('/sites/{site}/donations/export', [App\DonationController::class, 'csv'])->name('sites.donations.csv');
                    Route::put('/sites/{site}/donations/settings', [App\DonationController::class, 'settings'])->name('sites.donations.settings');
                    Route::post('/sites/{site}/donations/{donation}/received', [App\DonationController::class, 'received'])->name('sites.donations.received');
                    Route::post('/sites/{site}/donations/{donation}/cancel', [App\DonationController::class, 'cancel'])->name('sites.donations.cancel');
                    Route::post('/sites/{site}/donation-campaigns', [App\DonationController::class, 'campaignStore'])->name('sites.donations.campaigns.store');
                    Route::put('/sites/{site}/donation-campaigns/{campaign}', [App\DonationController::class, 'campaignUpdate'])->name('sites.donations.campaigns.update');
                    Route::delete('/sites/{site}/donation-campaigns/{campaign}', [App\DonationController::class, 'campaignDestroy'])->name('sites.donations.campaigns.destroy');
                    Route::get('/sites/{site}/reviews', [App\ReviewController::class, 'index'])->name('sites.reviews');
                    Route::post('/sites/{site}/reviews/{review}', [App\ReviewController::class, 'status'])->name('sites.reviews.status');
                    Route::delete('/sites/{site}/reviews/{review}', [App\ReviewController::class, 'destroy'])->name('sites.reviews.destroy');
                    Route::get('/sites/{site}/support', [App\SupportController::class, 'index'])->name('sites.support');
                    Route::get('/sites/{site}/support/{ticket}', [App\SupportController::class, 'show'])->name('sites.support.show');
                    Route::post('/sites/{site}/support/{ticket}/reply', [App\SupportController::class, 'reply'])->name('sites.support.reply');
                    Route::post('/sites/{site}/support/{ticket}/close', [App\SupportController::class, 'close'])->name('sites.support.close');
                    Route::get('/sites/{site}/newsletter', [App\NewsletterController::class, 'index'])->name('sites.newsletter');
                    Route::post('/sites/{site}/newsletter/import', [App\NewsletterController::class, 'import'])->name('sites.newsletter.import');
                    Route::post('/sites/{site}/newsletter/send', [App\NewsletterController::class, 'send'])->middleware('throttle:5,1')->name('sites.newsletter.send');
                    Route::post('/sites/{site}/newsletter/test', [App\NewsletterController::class, 'test'])->middleware('throttle:10,1')->name('sites.newsletter.test');
                    Route::post('/sites/{site}/newsletter/image', [App\NewsletterController::class, 'image'])->middleware('throttle:60,1')->name('sites.newsletter.image');
                    Route::get('/sites/{site}/newsletter/{campaign}/status', [App\NewsletterController::class, 'status'])->name('sites.newsletter.status');
                    Route::post('/sites/{site}/newsletter/{campaign}/retry', [App\NewsletterController::class, 'retry'])->middleware('throttle:5,1')->name('sites.newsletter.retry');

                    // Billing
                    Route::get('/billing', [App\BillingController::class, 'index'])->name('billing');
                    Route::get('/billing/start/{slug}', [App\BillingController::class, 'start'])->name('billing.start');
                    Route::post('/billing/currency', [App\BillingController::class, 'currency'])->name('billing.currency');
                    Route::post('/billing/checkout', [App\BillingController::class, 'checkout'])->middleware('throttle:10,1')->name('billing.checkout');
                    Route::get('/billing/return', [App\BillingController::class, 'returned'])->name('billing.return');
                    Route::get('/billing/status', [App\BillingController::class, 'status'])->name('billing.status');
                    Route::post('/billing/cancel', [App\BillingController::class, 'cancel'])->name('billing.cancel');
                    Route::post('/billing/change', [App\BillingController::class, 'change'])->name('billing.change');
                    Route::get('/billing/portal', [App\BillingController::class, 'portal'])->name('billing.portal');
                    Route::get('/billing/invoices/{invoice}', [App\BillingController::class, 'invoice'])->name('billing.invoice');
                });
            });
        });
    });

// Any extra platform domain sends visitors to the primary domain (one login, one cookie).
foreach (array_slice(config('pagezo.domains'), 1) as $extra) {
    Route::domain($extra)->middleware('web')->group(function () {
        Route::get('/{path?}', PrimaryRedirectController::class)->where('path', '.*');
    });
}

// 3. Seller sites (free subdomains and custom domains) ---------------------
Route::domain('{siteHost}')
    ->middleware('web')
    ->where(['siteHost' => '.+'])
    ->group(function () {
        // Domain ownership proof for custom domains (all three drivers).
        Route::get('/.well-known/pagezo-verify/{token}', [\App\Http\Controllers\Site\VerifyController::class, 'show'])->name('site.verify');

        // Buyer endpoints (site-store.js on the published site). Specific routes before the catch-all.
        Route::prefix('_pz')->group(function () {
            Route::get('/bootstrap', [Site\StorefrontController::class, 'bootstrap']);
            Route::get('/products', [Site\StorefrontController::class, 'products']);
            Route::post('/shipping', [Site\StorefrontController::class, 'quoteShipping'])->middleware('throttle:20,1');
            Route::post('/checkout', [Site\StorefrontController::class, 'checkout'])->middleware('throttle:20,1');
            Route::post('/pay/callback', [Site\StorefrontController::class, 'payCallback'])->name('site.pay.callback');
            Route::post('/pay/webhook/{provider}', [Site\StorefrontController::class, 'payWebhook']);
            Route::get('/donate', [Site\DonationController::class, 'config']);
            Route::post('/donate', [Site\DonationController::class, 'give'])->middleware('throttle:10,1');
            Route::get('/services', [Site\BookingController::class, 'services']);
            Route::get('/slots', [Site\BookingController::class, 'slots']);
            Route::post('/book', [Site\BookingController::class, 'book'])->middleware('throttle:10,1');
            Route::post('/assistant', [Site\AssistantController::class, 'chat'])->middleware('throttle:20,1');
            Route::post('/buy-course', [Site\LearnController::class, 'buy'])->middleware('throttle:10,1');
            Route::get('/reviews', [Site\EngagementController::class, 'reviews']);
            Route::post('/contact', [Site\EngagementController::class, 'contact'])->middleware('throttle:10,1');
            Route::post('/subscribe', [Site\EngagementController::class, 'subscribe'])->middleware('throttle:10,1');
        });

        // Buyer reviews (real buyers only, link from the paid-order email).
        Route::get('/r/{token}', [Site\EngagementController::class, 'showReviewForm']);
        Route::post('/r/{token}', [Site\EngagementController::class, 'submitReview'])->middleware('throttle:10,1');

        // Newsletter unsubscribe (link in campaign footers, works on any host).
        Route::get('/s/{siteId}/unsubscribe/{subscriber}', [App\NewsletterController::class, 'unsubscribe'])->name('site.unsubscribe');

        // Student area on the seller site (their own accounts and guard).
        Route::get('/login', [Site\StudentAuthController::class, 'showLogin']);
        Route::post('/login', [Site\StudentAuthController::class, 'login'])->middleware('throttle:10,1');
        Route::get('/register', [Site\StudentAuthController::class, 'showRegister']);
        Route::post('/register', [Site\StudentAuthController::class, 'register'])->middleware('throttle:10,1');
        Route::post('/logout', [Site\StudentAuthController::class, 'logout']);
        Route::get('/learn', [Site\LearnController::class, 'index']);
        Route::get('/learn/{slug}', [Site\LearnController::class, 'show']);
        Route::post('/learn/{slug}/enroll', [Site\LearnController::class, 'enrollFree']);
        Route::get('/learn/{slug}/{lesson}/stream', [Site\LearnController::class, 'stream'])->middleware('throttle:240,1');
        Route::get('/learn/{slug}/{lesson}', [Site\LearnController::class, 'lesson']);
        Route::get('/d/{token}', [Site\DownloadController::class, 'show']);

        Route::get('/{path?}', SiteController::class)->where('path', '.*')->name('site.show');
    });