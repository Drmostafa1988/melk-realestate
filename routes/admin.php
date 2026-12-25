<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BlogController;
use App\Http\Controllers\Admin\CalculatorController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmailHubController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\HousingModelController;
use App\Http\Controllers\Admin\LeadController;
use App\Http\Controllers\Admin\MarketingController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PortalMemberController;
use App\Http\Controllers\Admin\PortalUnionController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SeoController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

// Admin Auth Routes (Strictly Arabic RTL, Throttled Login)
Route::prefix('admin')->middleware(['admin.ar'])->name('admin.')->group(function (): void {
    Route::middleware('guest:web')->group(function (): void {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:admin-login')
            ->name('login.store');
    });

    // Protected Executive Admin Dashboard (auth + active account + explicit permission middleware on EVERY route)
    Route::middleware(['auth:web', 'active.user'])->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        // Self-Service Account & Security Profile (Super Admin & Every Authenticated Team Member)
        Route::prefix('profile')->name('profile.')->group(function (): void {
            Route::get('/', [ProfileController::class, 'edit'])->name('edit');
            Route::put('/', [ProfileController::class, 'updateProfile'])->name('update');
            Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password');
        });

        Route::get('/', [DashboardController::class, 'index'])
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        // Real-Time Executive Notifications (Strictly Scoped to Authenticated User)
        Route::middleware('permission:dashboard.view')->prefix('notifications')->name('notifications.')->group(function (): void {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::get('/poll', [NotificationController::class, 'poll'])->name('poll');
            Route::post('/read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
            Route::post('/{notification}/read', [NotificationController::class, 'markRead'])->name('read');
            Route::delete('/{notification}', [NotificationController::class, 'destroy'])->name('destroy');
        });

        // Mini Leads CRM
        Route::get('/leads', [LeadController::class, 'index'])
            ->middleware('permission:leads.view|leads.view_own')
            ->name('leads.index');
        Route::get('/leads/export', [LeadController::class, 'export'])
            ->middleware('permission:leads.export')
            ->name('leads.export');
        Route::get('/leads/{lead}', [LeadController::class, 'show'])
            ->middleware('permission:leads.view|leads.view_own')
            ->name('leads.show');
        Route::patch('/leads/{lead}', [LeadController::class, 'update'])
            ->middleware('permission:leads.manage|leads.view_own')
            ->name('leads.update');
        Route::post('/leads/{lead}/notes', [LeadController::class, 'storeNote'])
            ->middleware('permission:leads.manage|leads.view_own')
            ->name('leads.notes.store');
        Route::post('/leads/{lead}/send-email', [LeadController::class, 'sendEmail'])
            ->middleware('permission:leads.manage|leads.view_own')
            ->name('leads.send-email');
        Route::delete('/leads/{lead}', [LeadController::class, 'destroy'])
            ->middleware('permission:leads.delete')
            ->name('leads.destroy');

        // Projects Manager (Current & Completed)
        Route::middleware('permission:projects.manage')->group(function (): void {
            Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
            Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
            Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
            Route::get('/projects/{project:id}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
            Route::put('/projects/{project:id}', [ProjectController::class, 'update'])->name('projects.update');
            Route::delete('/projects/{project:id}', [ProjectController::class, 'destroy'])->name('projects.destroy');
            Route::post('/projects/{project:id}/media', [ProjectController::class, 'storeMedia'])->name('projects.media.store');
            Route::delete('/projects/{project:id}/media/{media}', [ProjectController::class, 'destroyMedia'])->name('projects.media.destroy');
            Route::post('/projects/{project:id}/units', [ProjectController::class, 'storeUnit'])->name('projects.units.store');
            Route::delete('/projects/{project:id}/units/{unit}', [ProjectController::class, 'destroyUnit'])->name('projects.units.destroy');
            Route::post('/projects/{project:id}/updates', [ProjectController::class, 'storeUpdate'])->name('projects.updates.store');
            Route::delete('/projects/{project:id}/updates/{update}', [ProjectController::class, 'destroyUpdate'])->name('projects.updates.destroy');
        });

        // Co-Owners Portal, Project Union Groups & Financial Transparency (Strict RBAC: portal.manage)
        Route::middleware('permission:portal.manage')->prefix('portal')->name('portal.')->group(function (): void {
            Route::get('/unions', [PortalUnionController::class, 'index'])->name('unions.index');
            Route::post('/unions', [PortalUnionController::class, 'store'])->name('unions.store');
            Route::get('/unions/{union}', [PortalUnionController::class, 'show'])->name('unions.show');
            Route::put('/unions/{union}', [PortalUnionController::class, 'update'])->name('unions.update');

            Route::post('/unions/{union}/stages', [PortalUnionController::class, 'storeStage'])->name('unions.stages.store');
            Route::put('/unions/{union}/stages/{stage}', [PortalUnionController::class, 'updateStage'])->name('unions.stages.update');
            Route::delete('/unions/{union}/stages/{stage}', [PortalUnionController::class, 'destroyStage'])->name('unions.stages.destroy');
            Route::post('/unions/{union}/stages/{stage}/media', [PortalUnionController::class, 'storeStageMedia'])->name('unions.stages.media.store');
            Route::delete('/unions/{union}/stages/{stage}/media/{media}', [PortalUnionController::class, 'destroyStageMedia'])->name('unions.stages.media.destroy');

            Route::post('/unions/{union}/ledger', [PortalUnionController::class, 'storeLedgerEntry'])->name('unions.ledger.store');
            Route::get('/unions/{union}/ledger/{entry}/attachment', [PortalUnionController::class, 'downloadLedgerAttachment'])->name('unions.ledger.attachment');
            Route::delete('/unions/{union}/ledger/{entry}', [PortalUnionController::class, 'destroyLedgerEntry'])->name('unions.ledger.destroy');

            Route::post('/unions/{union}/issues', [PortalUnionController::class, 'storeIssue'])->name('unions.issues.store');
            Route::put('/unions/{union}/issues/{issue}', [PortalUnionController::class, 'updateIssue'])->name('unions.issues.update');
            Route::post('/unions/{union}/issues/{issue}/comments', [PortalUnionController::class, 'storeIssueComment'])->name('unions.issues.comments.store');
            Route::delete('/unions/{union}/issues/{issue}', [PortalUnionController::class, 'destroyIssue'])->name('unions.issues.destroy');

            Route::post('/unions/{union}/documents', [PortalUnionController::class, 'storeDocument'])->name('unions.documents.store');
            Route::get('/unions/{union}/documents/{document}', [PortalUnionController::class, 'downloadDocument'])->name('unions.documents.download');
            Route::delete('/unions/{union}/documents/{document}', [PortalUnionController::class, 'destroyDocument'])->name('unions.documents.destroy');

            Route::post('/unions/{union}/memberships', [PortalMemberController::class, 'storeMembership'])->name('unions.memberships.store');
            Route::put('/unions/{union}/memberships/{membership}', [PortalMemberController::class, 'updateMembership'])->name('unions.memberships.update');
            Route::delete('/unions/{union}/memberships/{membership}', [PortalMemberController::class, 'destroyMembership'])->name('unions.memberships.destroy');
            Route::post('/unions/{union}/memberships/{membership}/payments', [PortalMemberController::class, 'storePayment'])->name('unions.memberships.payments.store');
            Route::get('/unions/{union}/payments/{payment}/receipt', [PortalMemberController::class, 'downloadPaymentReceipt'])->name('unions.payments.receipt');
            Route::delete('/unions/{union}/payments/{payment}', [PortalMemberController::class, 'destroyPayment'])->name('unions.payments.destroy');

            Route::get('/members', [PortalMemberController::class, 'index'])->name('members.index');
            Route::post('/members', [PortalMemberController::class, 'store'])->name('members.store');
            Route::put('/members/{member}', [PortalMemberController::class, 'update'])->name('members.update');
            Route::patch('/members/{member}/toggle-status', [PortalMemberController::class, 'toggleStatus'])->name('members.toggle-status');
            Route::post('/members/{member}/reset-password', [PortalMemberController::class, 'resetPassword'])->name('members.reset-password');
            Route::delete('/members/{member}', [PortalMemberController::class, 'destroy'])->name('members.destroy');
        });

        // Dual-Mode Savings Calculator Engine
        Route::middleware('permission:calculator.manage')->group(function (): void {
            Route::get('/calculator', [CalculatorController::class, 'edit'])->name('calculator.edit');
            Route::put('/calculator', [CalculatorController::class, 'update'])->name('calculator.update');
        });

        // Video Testimonials (3D Coverflow)
        Route::middleware('permission:testimonials.manage')->group(function (): void {
            Route::get('/testimonials', [TestimonialController::class, 'index'])->name('testimonials.index');
            Route::post('/testimonials', [TestimonialController::class, 'store'])->name('testimonials.store');
            Route::put('/testimonials/{testimonial}', [TestimonialController::class, 'update'])->name('testimonials.update');
            Route::delete('/testimonials/{testimonial}', [TestimonialController::class, 'destroy'])->name('testimonials.destroy');
        });

        // FAQs
        Route::middleware('permission:faqs.manage')->group(function (): void {
            Route::get('/faqs', [FaqController::class, 'index'])->name('faqs.index');
            Route::post('/faqs', [FaqController::class, 'store'])->name('faqs.store');
            Route::put('/faqs/{faq}', [FaqController::class, 'update'])->name('faqs.update');
            Route::delete('/faqs/{faq}', [FaqController::class, 'destroy'])->name('faqs.destroy');
        });

        // Blog & Categories
        Route::middleware('permission:blog.manage')->group(function (): void {
            Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
            Route::get('/blog/create', [BlogController::class, 'create'])->name('blog.create');
            Route::post('/blog', [BlogController::class, 'store'])->name('blog.store');
            Route::get('/blog/{post:id}/edit', [BlogController::class, 'edit'])->name('blog.edit');
            Route::put('/blog/{post:id}', [BlogController::class, 'update'])->name('blog.update');
            Route::delete('/blog/{post:id}', [BlogController::class, 'destroy'])->name('blog.destroy');
            Route::post('/blog-categories', [BlogController::class, 'storeCategory'])->name('blog.categories.store');
            Route::delete('/blog-categories/{category:id}', [BlogController::class, 'destroyCategory'])->name('blog.categories.destroy');
        });

        // Dynamic Pages & Landing Content CMS (100% Dynamic Copy with Smart Length Guards)
        Route::middleware('permission:content.manage|settings.manage')->group(function (): void {
            Route::get('/content', [ContentController::class, 'edit'])->name('content.edit');
            Route::put('/content/{group}', [ContentController::class, 'update'])->name('content.update');

            Route::get('/housing-models', [HousingModelController::class, 'index'])->name('housing-models.index');
            Route::post('/housing-models', [HousingModelController::class, 'store'])->name('housing-models.store');
            Route::put('/housing-models/{housingModel}', [HousingModelController::class, 'update'])->name('housing-models.update');
            Route::delete('/housing-models/{housingModel}', [HousingModelController::class, 'destroy'])->name('housing-models.destroy');
        });

        // Enterprise SEO Hub, Sitemap, Robots.txt & 301/410 Redirects
        Route::middleware('permission:seo.manage|settings.manage|content.manage')->group(function (): void {
            Route::get('/seo', [SeoController::class, 'index'])->name('seo.index');
            Route::put('/seo/global', [SeoController::class, 'updateGlobal'])->name('seo.update-global');
            Route::put('/seo/pages', [SeoController::class, 'updatePages'])->name('seo.update-pages');
            Route::put('/seo/technical', [SeoController::class, 'updateTechnical'])->name('seo.update-technical');
            Route::post('/seo/sitemap-refresh', [SeoController::class, 'refreshSitemap'])->name('seo.sitemap-refresh');
            Route::post('/seo/redirects', [SeoController::class, 'storeRedirect'])->name('seo.redirects.store');
            Route::patch('/seo/redirects/{redirect}/toggle', [SeoController::class, 'toggleRedirect'])->name('seo.redirects.toggle');
            Route::delete('/seo/redirects/{redirect}', [SeoController::class, 'destroyRedirect'])->name('seo.redirects.destroy');
        });

        // Dynamic Email Configuration, Templates Studio, Campaigns & Delivery Logs (Zero .env Edits)
        Route::middleware('permission:emails.manage|settings.manage')->prefix('emails')->name('emails.')->group(function (): void {
            Route::get('/', [EmailHubController::class, 'index'])->name('index');
            Route::put('/config', [EmailHubController::class, 'updateConfig'])->name('config.update');
            Route::post('/test', [EmailHubController::class, 'sendTest'])->name('test');
            Route::put('/templates/{template}', [EmailHubController::class, 'updateTemplate'])->name('templates.update');
            Route::post('/templates/{template}/reset', [EmailHubController::class, 'resetTemplate'])->name('templates.reset');
            Route::post('/templates/{template}/preview', [EmailHubController::class, 'previewTemplate'])->name('templates.preview');
            Route::post('/campaigns/send', [EmailHubController::class, 'sendCampaign'])->name('campaigns.send');
            Route::post('/logs/{log}/retry', [EmailHubController::class, 'retryLog'])->name('logs.retry');
        });

        // Marketing Analytics, Scroll/Section Tracking & Meta Conversions API (CAPI)
        Route::prefix('marketing')->name('marketing.')->group(function (): void {
            Route::get('/', [MarketingController::class, 'index'])
                ->middleware('permission:marketing.manage|settings.manage|leads.view')
                ->name('index');
            Route::put('/config', [MarketingController::class, 'updateConfig'])
                ->middleware('permission:marketing.manage|settings.manage')
                ->name('config.update');
            Route::post('/capi/test', [MarketingController::class, 'sendTestCapi'])
                ->middleware('permission:marketing.manage|settings.manage')
                ->name('capi.test');
            Route::delete('/reset', [MarketingController::class, 'resetAnalytics'])
                ->middleware('permission:marketing.manage|settings.manage')
                ->name('reset');
        });

        // Settings, Logo & Marketing Pixels
        Route::middleware('permission:settings.manage')->group(function (): void {
            Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        });

        // Team, Dynamic Roles & Permissions Matrix (RBAC)
        Route::middleware('permission:users.manage')->group(function (): void {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
            Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

            Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
            Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
            Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
        });

        // Immutable Audit Logs
        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('permission:audit.view')
            ->name('audit-logs.index');
    });
});
