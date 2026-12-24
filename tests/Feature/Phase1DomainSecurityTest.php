<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Leads\CaptureLeadAction;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\Lead;
use App\Models\Project;
use App\Models\User;
use App\Services\CalculatorService;
use App\Services\EmbedUrlService;
use App\Services\HtmlSanitizerService;
use App\Services\RoleHierarchyGuard;
use App\Services\SettingsService;
use Database\Seeders\MelkDemoSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Phase1DomainSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculator_supports_both_fixed_and_tiered_modes_with_clamping(): void
    {
        $settings = app(SettingsService::class);
        $calc = app(CalculatorService::class);

        // Fixed percentage mode (default 55%)
        $fixed = $calc->evaluate(3000000);
        $this->assertSame('fixed_percentage', $fixed['mode']);
        $this->assertSame(3000000, $fixed['market_price_egp']);
        $this->assertSame(1650000, $fixed['savings_egp']);
        $this->assertSame(1350000, $fixed['melk_price_egp']);

        // Out-of-bounds clamping
        $clampedHigh = $calc->evaluate(999999999);
        $this->assertSame(9000000, $clampedHigh['market_price_egp']);

        // Switch to Tiered Brackets mode via SettingsService (verifies cache flush!)
        $cfg = $settings->get('calculator');
        $cfg['mode'] = 'tiered_brackets';
        $settings->put('calculator', 'calculator', $cfg);

        $tierLow = $calc->evaluate(2000000);
        $this->assertSame('tiered_brackets', $tierLow['mode']);
        $this->assertSame(45.0, $tierLow['saving_percent']);
        $this->assertSame(900000, $tierLow['savings_egp']);

        $tierHigh = $calc->evaluate(8000000);
        $this->assertSame(65.0, $tierHigh['saving_percent']);
        $this->assertSame(5200000, $tierHigh['savings_egp']);

        // Verify shrinking brackets from 3 down to 2 does NOT resurrect the deleted 3rd default bracket
        $cfg['brackets'] = [
            ['min_egp' => 1500000, 'max_egp' => 4000000, 'saving_percent' => 40.0, 'label_ar' => 'شريحة 1', 'label_en' => 'Tier 1'],
            ['min_egp' => 4000001, 'max_egp' => 9000000, 'saving_percent' => 50.0, 'label_ar' => 'شريحة 2', 'label_en' => 'Tier 2'],
        ];
        $settings->put('calculator', 'calculator', $cfg);
        $this->assertCount(2, $calc->config()['brackets']);
        $this->assertSame(50.0, $calc->evaluate(8000000)['saving_percent']);
    }

    public function test_capture_lead_normalizes_arabic_digits_deduplicates_and_rejects_draft_projects(): void
    {
        $draftProject = Project::query()->create([
            'slug' => 'secret-draft-project',
            'type' => ProjectType::Current,
            'status' => ProjectStatus::Draft,
            'title' => ['ar' => 'مشروع مسودة', 'en' => 'Draft Project'],
        ]);

        $action = app(CaptureLeadAction::class);

        $first = $action->execute([
            'full_name' => 'أحمد علي',
            'phone' => '٠١٠١٢٣٤٥٦٧٨',
            'project_id' => $draftProject->id,
            'calculator_budget_egp' => 4000000,
            'source_page' => 'hero',
        ]);

        $this->assertFalse($first['is_duplicate']);
        $this->assertSame('201012345678', $first['lead']->phone_normalized);
        $this->assertNull($first['lead']->project_id, 'Draft project ID must never be attached to public lead.');
        $this->assertSame(2200000, $first['lead']->calculator_estimated_saving_egp);

        // Immediate duplicate submission within 10 min returns existing lead without creating a duplicate row
        $second = $action->execute([
            'full_name' => 'أحمد علي',
            'phone' => '+20 101 234 5678',
            'source_page' => 'popup',
        ]);

        $this->assertTrue($second['is_duplicate']);
        $this->assertSame($first['lead']->id, $second['lead']->id);
        $this->assertSame(1, Lead::query()->count());
    }

    public function test_html_sanitizer_strips_xss_and_preserves_safe_formatting(): void
    {
        $sanitizer = app(HtmlSanitizerService::class);
        $dirty = '<h3>عنوان</h3><p>نص سليم</p><script>alert(1)</script><img src=x onerror=alert(2)><a href="javascript:alert(3)">x</a>';
        $clean = $sanitizer->clean($dirty);

        $this->assertStringContainsString('<h3>عنوان</h3>', $clean);
        $this->assertStringContainsString('<p>نص سليم</p>', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
    }

    public function test_embed_url_service_enforces_strict_host_allowlists(): void
    {
        $embeds = app(EmbedUrlService::class);

        $this->assertSame(
            'https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?rel=0&modestbranding=1',
            $embeds->videoEmbedUrl('https://www.youtube.com/shorts/aqz-KE-bpKQ')
        );
        $this->assertNull($embeds->videoEmbedUrl('javascript:alert(1)'));
        $this->assertNull($embeds->videoEmbedUrl('https://evil.example.com/embed/123'));

        $this->assertNotNull($embeds->googleMapEmbedUrl('https://www.google.com/maps/embed?pb=!1m18'));
        $this->assertNull($embeds->googleMapEmbedUrl('https://evil.example.com/maps/embed'));
    }

    public function test_role_hierarchy_prevents_escalation_and_protects_primary_super_admin(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();

        $manager = User::query()->create([
            'name' => 'مدير مبيعات',
            'email' => 'manager@melkrealestate.eg',
            'password' => 'Secret@1234',
            'is_active' => true,
        ]);
        $manager->assignRole('sales_manager');

        $guard = app(RoleHierarchyGuard::class);

        $this->assertFalse($guard->canAssignRole($manager, 'super_admin'));
        $this->assertFalse($guard->canAssignRole($manager, 'sales_manager'));
        $this->assertTrue($guard->canAssignRole($manager, 'sales_agent'));
        $this->assertFalse($guard->canManageUser($manager, $superAdmin));
        $this->assertFalse($guard->canManageUser($superAdmin, $superAdmin));
        $this->assertTrue($guard->canManageUser($superAdmin, $manager));
    }

    public function test_seeders_are_completely_idempotent(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(MelkDemoSeeder::class);

        $projectCount = Project::query()->count();
        $faqCount = \App\Models\Faq::query()->count();
        $testimonialCount = \App\Models\VideoTestimonial::query()->count();
        $blogCount = \App\Models\BlogPost::query()->count();

        // Running a second time must not duplicate records
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(MelkDemoSeeder::class);

        $this->assertSame($projectCount, Project::query()->count());
        $this->assertSame($faqCount, \App\Models\Faq::query()->count());
        $this->assertSame($testimonialCount, \App\Models\VideoTestimonial::query()->count());
        $this->assertSame($blogCount, \App\Models\BlogPost::query()->count());
        $this->assertGreaterThanOrEqual(6, $projectCount);
    }
}
