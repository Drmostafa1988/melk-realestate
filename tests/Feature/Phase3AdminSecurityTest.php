<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BlogPostStatus;
use App\Enums\LeadStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\AuditLog;
use App\Models\BlogPost;
use App\Models\Lead;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class Phase3AdminSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_unauthenticated_guests_are_redirected_away_from_all_admin_routes(): void
    {
        $routes = [
            '/admin',
            '/admin/leads',
            '/admin/leads/export',
            '/admin/projects',
            '/admin/calculator',
            '/admin/testimonials',
            '/admin/faqs',
            '/admin/blog',
            '/admin/settings',
            '/admin/users',
            '/admin/audit-logs',
        ];

        foreach ($routes as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
    }

    public function test_admin_login_works_enforces_arabic_rtl_and_blocks_inactive_users(): void
    {
        $admin = User::query()->where('is_super_admin', true)->firstOrFail();

        // Even after visiting /en, /admin stays strictly Arabic RTL
        $this->get('/en')->assertOk();

        $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'Melk@2026!Secure',
        ])->assertRedirect('/admin');

        $this->get('/admin')
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('لوحة المتابعة التنفيذية');

        $this->assertTrue(AuditLog::query()->where('action', 'admin.login_success')->exists());

        // Deactivate an agent and verify they are blocked immediately
        $agent = User::query()->where('email', 'sales.agent@melkrealestate.eg')->firstOrFail();
        $agent->update(['is_active' => false]);

        $this->actingAs($agent)->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_rbac_and_idor_prevent_sales_agent_from_accessing_restricted_modules_or_other_leads(): void
    {
        $agent = User::query()->where('email', 'sales.agent@melkrealestate.eg')->firstOrFail();
        $admin = User::query()->where('is_super_admin', true)->firstOrFail();

        $ownLead = Lead::query()->where('assigned_to', $agent->id)->firstOrFail();
        $otherLead = Lead::query()->where('assigned_to', $admin->id)->firstOrFail();

        $this->actingAs($agent)->get('/admin/leads')->assertOk();
        $this->actingAs($agent)->get("/admin/leads/{$ownLead->id}")->assertOk();

        // IDOR check: Sales Agent MUST receive 403 on another user's lead!
        $this->actingAs($agent)->get("/admin/leads/{$otherLead->id}")->assertForbidden();
        $this->actingAs($agent)->patch("/admin/leads/{$otherLead->id}", [
            'status' => LeadStatus::Contacted->value,
            'priority' => 'hot',
        ])->assertForbidden();

        // RBAC check: Sales Agent MUST receive 403 on restricted admin modules!
        $this->actingAs($agent)->get('/admin/projects')->assertForbidden();
        $this->actingAs($agent)->get('/admin/calculator')->assertForbidden();
        $this->actingAs($agent)->get('/admin/settings')->assertForbidden();
        $this->actingAs($agent)->get('/admin/users')->assertForbidden();
        $this->actingAs($agent)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($agent)->get('/admin/leads/export')->assertForbidden();
    }

    public function test_anti_escalation_blocks_sales_manager_from_promoting_super_admin_or_deleting_primary_admin(): void
    {
        $manager = User::query()->where('email', 'sales.manager@melkrealestate.eg')->firstOrFail();
        $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();

        // Even if manager somehow tries direct POST to /admin/users, permission middleware blocks it
        $this->actingAs($manager)->post('/admin/users', [
            'name' => 'Attacker',
            'email' => 'attacker@example.com',
            'password' => 'Secret1234!',
            'role' => 'super_admin',
        ])->assertForbidden();

        // Primary super_admin cannot delete themselves even as super_admin
        $this->actingAs($superAdmin)->delete("/admin/users/{$superAdmin->id}")->assertForbidden();
    }

    public function test_dual_mode_calculator_update_from_admin_reflects_immediately_on_public_homepage(): void
    {
        $admin = User::query()->where('is_super_admin', true)->firstOrFail();

        $this->actingAs($admin)->put('/admin/calculator', [
            'mode' => 'tiered_brackets',
            'min_budget_egp' => 1500000,
            'max_budget_egp' => 9000000,
            'step_egp' => 100000,
            'default_budget_egp' => 4000000,
            'fixed_saving_percent' => 50,
            'brackets' => [
                ['min_egp' => 1500000, 'max_egp' => 4500000, 'saving_percent' => 48, 'label_ar' => 'شريحة اختبار مخصصة', 'label_en' => 'Custom Test Tier'],
                ['min_egp' => 4500001, 'max_egp' => 9000000, 'saving_percent' => 62, 'label_ar' => 'شريحة كبرى', 'label_en' => 'Upper Tier'],
            ],
        ])->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertSee('tiered_brackets')
            ->assertSee('Custom Test Tier');

        $eval = app(\App\Services\CalculatorService::class)->evaluate(4000000);
        $this->assertSame(48.0, $eval['saving_percent']);
        $this->assertSame('شريحة اختبار مخصصة', $eval['bracket_label_ar']);
    }

    public function test_csv_export_neutralizes_excel_formula_injection(): void
    {
        $admin = User::query()->where('is_super_admin', true)->firstOrFail();

        Lead::query()->create([
            'full_name' => '=CMD|\' /C calc\'!A0',
            'phone' => '01088776655',
            'phone_normalized' => '201088776655',
            'source_page' => 'hero',
            'locale' => 'ar',
            'status' => LeadStatus::New,
        ]);

        $res = $this->actingAs($admin)->get('/admin/leads/export');
        $res->assertOk();
        $content = $res->streamedContent();
        $this->assertStringContainsString("'=CMD|", $content);
    }

    public function test_blog_post_creation_strips_stored_xss_and_project_brochure_downloads_securely(): void
    {
        $admin = User::query()->where('is_super_admin', true)->firstOrFail();

        $this->actingAs($admin)->post('/admin/blog', [
            'title_ar' => 'مقال اختبار أمان',
            'slug' => 'security-xss-test',
            'content_ar' => '<p>فقرة آمنة</p><script>alert("xss")</script>',
            'reading_time_minutes' => 3,
            'status' => BlogPostStatus::Published->value,
        ])->assertRedirect('/admin/blog');

        $post = BlogPost::query()->where('slug', 'security-xss-test')->firstOrFail();
        $this->assertStringNotContainsString('<script', $post->getTranslation('content', 'ar'));

        $this->get('/blog/security-xss-test')
            ->assertOk()
            ->assertSee('فقرة آمنة')
            ->assertDontSee('<script>alert("xss")</script>', false);

        // Brochure download increments counter cleanly on published project
        $project = Project::query()->where('slug', 'melk-october-b2-31')->firstOrFail();
        $before = $project->brochure_downloads_count;
        $this->get('/projects/melk-october-b2-31/brochure')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($before + 1, $project->fresh()->brochure_downloads_count);
    }

    public function test_project_store_rejects_fake_pdf_without_pdf_magic_signature(): void
    {
        Storage::fake('public');
        $admin = User::query()->where('is_super_admin', true)->firstOrFail();

        $fakePdf = UploadedFile::fake()->createWithContent('evil.pdf', '<?php echo "pwned"; ?>');

        $res = $this->actingAs($admin)->post('/admin/projects', [
            'title_ar' => 'مشروع اختبار ملف مزيف',
            'type' => ProjectType::Current->value,
            'status' => ProjectStatus::Draft->value,
            'completion_percentage' => 10,
            'brochure_file' => $fakePdf,
        ]);

        $res->assertSessionHasErrors('brochure_file');
        $this->assertDatabaseMissing('projects', ['title->ar' => 'مشروع اختبار ملف مزيف']);
    }

    public function test_settings_enforce_hero_title_character_limit_to_protect_above_the_fold_layout(): void
    {
        $admin = User::query()->where('is_super_admin', true)->firstOrFail();

        $tooLongArabic = str_repeat('م', 75);
        $this->actingAs($admin)->put('/admin/settings', [
            'site_name_ar' => 'مِلك',
            'site_name_en' => 'MELK',
            'hero_title_ar' => $tooLongArabic,
            'hero_title_en' => 'Valid short title',
        ])->assertSessionHasErrors('hero_title_ar');

        $this->actingAs($admin)->put('/admin/settings', [
            'site_name_ar' => 'مِلك',
            'site_name_en' => 'MELK',
            'hero_title_ar' => 'امتلك بيتك بسعر التكلفة الحقيقي مع مِلك',
            'hero_title_en' => 'Own your home at true build cost with MELK',
        ])->assertSessionHasNoErrors()->assertRedirect();
    }
}
