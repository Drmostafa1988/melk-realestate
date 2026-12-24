<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BlogPostStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\BlogPost;
use App\Models\Project;
use App\Models\SeoRedirect;
use App\Models\User;
use App\Support\SlugHelper;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase5EnterpriseSeoAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $salesAgent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superAdmin = User::query()->create([
            'name' => 'Super Admin',
            'email' => 'seo-admin@melk.test',
            'password' => Hash::make('StrongPass123!'),
            'is_active' => true,
        ]);
        $this->superAdmin->assignRole('super_admin');

        $this->salesAgent = User::query()->create([
            'name' => 'Sales Agent',
            'email' => 'seo-agent@melk.test',
            'password' => Hash::make('StrongPass123!'),
            'is_active' => true,
        ]);
        $this->salesAgent->assignRole('sales_agent');
    }

    public function test_auto_slug_generates_clean_arabic_and_english_slugs(): void
    {
        $this->assertSame('شقق-بسعر-التكلفة-في-أكتوبر', SlugHelper::slugify('  شقق بسعر التكلفة في أكتوبر!! '));
        $this->assertSame('melk-october-b2-31', SlugHelper::slugify('MELK October — B2/31!'));

        // Creating a blog post with ONLY Arabic title auto-generates an Arabic slug cleanly
        $res = $this->actingAs($this->superAdmin)->post('/admin/blog', [
            'title_ar' => 'دليل التملك التشاركي في مصر',
            'content_ar' => '<p>محتوى تعريفي مفيد</p>',
            'reading_time_minutes' => 5,
            'status' => BlogPostStatus::Published->value,
            'meta_title_ar' => 'دليل التملك التشاركي | مِلك',
            'meta_description_ar' => 'شرح كامل لنظام اتحاد الملاك بسعر التكلفة.',
            'meta_keywords_ar' => 'اتحاد ملاك، ملك، شقق بسعر التكلفة',
            'og_title_ar' => 'مشاركة التملك التشاركي',
            'robots_index' => '1',
            'robots_follow' => '1',
        ]);

        $res->assertRedirect('/admin/blog');

        $post = BlogPost::query()->firstOrFail();
        $this->assertSame('دليل-التملك-التشاركي-في-مصر', $post->slug);
        $this->assertSame('دليل التملك التشاركي | مِلك', $post->getTranslation('meta_title', 'ar'));
        $this->assertSame('اتحاد ملاك، ملك، شقق بسعر التكلفة', $post->getTranslation('meta_keywords', 'ar'));

        // Public Arabic-slug blog URL renders full SEO meta & BreadcrumbList JSON-LD
        $publicRes = $this->get('/blog/'.rawurlencode($post->slug));
        $publicRes->assertOk();
        $publicRes->assertSee('<title>دليل التملك التشاركي | مِلك</title>', false);
        $publicRes->assertSee('name="keywords" content="اتحاد ملاك، ملك، شقق بسعر التكلفة"', false);
        $publicRes->assertSee('property="og:title" content="مشاركة التملك التشاركي"', false);
        $publicRes->assertSee('BreadcrumbList', false);
        $publicRes->assertSee('BlogPosting', false);
    }

    public function test_noindex_article_is_marked_noindex_and_excluded_from_sitemap(): void
    {
        $this->actingAs($this->superAdmin)->post('/admin/blog', [
            'title_ar' => 'مقال خاص غير مؤرشف',
            'title_en' => 'Private Unindexed Article',
            'content_ar' => '<p>محتوى خاص</p>',
            'reading_time_minutes' => 3,
            'status' => BlogPostStatus::Published->value,
            'robots_index' => '0',
            'robots_follow' => '0',
        ])->assertRedirect('/admin/blog');

        $post = BlogPost::query()->where('slug', 'private-unindexed-article')->firstOrFail();
        $this->assertFalse($post->robots_index);
        $this->assertFalse($post->robots_follow);

        $this->get('/blog/private-unindexed-article')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOk();
        $sitemap->assertDontSee('private-unindexed-article');
    }

    public function test_invalid_custom_json_ld_is_rejected_and_script_breakout_is_escaped(): void
    {
        // Invalid JSON rejected cleanly
        $this->actingAs($this->superAdmin)->post('/admin/blog', [
            'title_ar' => 'مقال خطأ',
            'content_ar' => '<p>نص</p>',
            'reading_time_minutes' => 3,
            'status' => BlogPostStatus::Draft->value,
            'custom_json_ld' => '{not valid json',
        ])->assertSessionHasErrors('custom_json_ld');

        // Valid JSON containing </script> is safely hex-escaped in output
        $this->actingAs($this->superAdmin)->post('/admin/blog', [
            'title_ar' => 'مقال آمن',
            'title_en' => 'Safe Schema Post',
            'content_ar' => '<p>نص</p>',
            'reading_time_minutes' => 3,
            'status' => BlogPostStatus::Published->value,
            'custom_json_ld' => json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'HowTo',
                'name' => '</script><script>alert(1)</script>',
            ]),
        ])->assertRedirect('/admin/blog');

        $page = $this->get('/blog/safe-schema-post');
        $page->assertOk();
        $page->assertDontSee('</script><script>alert(1)</script>', false);
        $page->assertSee('\u003C/script\u003E', false);
    }

    public function test_seo_redirects_301_410_loop_prevention_and_auto_redirect_on_slug_change(): void
    {
        // Create 301 redirect via Admin SEO Hub
        $this->actingAs($this->superAdmin)->post('/admin/seo/redirects', [
            'source_url' => '/legacy-offer',
            'destination_url' => '/projects',
            'redirect_type' => '301',
        ])->assertRedirect();

        $this->get('/legacy-offer')->assertRedirect('/projects')->assertStatus(301);

        // Create 410 Gone rule
        $this->actingAs($this->superAdmin)->post('/admin/seo/redirects', [
            'source_url' => '/removed-promo',
            'redirect_type' => '410',
        ])->assertRedirect();

        $this->get('/removed-promo')->assertStatus(410);

        // Reject redirect loop (A -> B when B -> A exists)
        $this->actingAs($this->superAdmin)->post('/admin/seo/redirects', [
            'source_url' => '/projects',
            'destination_url' => '/legacy-offer',
            'redirect_type' => '301',
        ])->assertSessionHasErrors('destination_url');

        // Reject unsafe javascript: destination
        $this->actingAs($this->superAdmin)->post('/admin/seo/redirects', [
            'source_url' => '/bad-link',
            'destination_url' => 'javascript:alert(1)',
            'redirect_type' => '301',
        ])->assertSessionHasErrors('destination_url');

        // Changing a published project's slug auto-creates a 301 redirect!
        $project = Project::query()->create([
            'slug' => 'old-october-tower',
            'type' => ProjectType::Current,
            'status' => ProjectStatus::Published,
            'title' => ['ar' => 'عمارة أكتوبر', 'en' => 'October Tower'],
            'completion_percentage' => 30,
        ]);

        $this->actingAs($this->superAdmin)->put('/admin/projects/'.$project->id, [
            'title_ar' => 'عمارة أكتوبر الجديدة',
            'title_en' => 'New October Tower',
            'slug' => 'new-october-tower',
            'type' => ProjectType::Current->value,
            'status' => ProjectStatus::Published->value,
            'completion_percentage' => 35,
            'create_redirect_on_slug_change' => '1',
            'robots_index' => '1',
            'robots_follow' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('seo_redirects', [
            'source_url_normalized' => '/projects/old-october-tower',
            'destination_url' => '/projects/new-october-tower',
            'redirect_type' => '301',
        ]);

        $this->get('/projects/old-october-tower')
            ->assertRedirect('/projects/new-october-tower')
            ->assertStatus(301);
    }

    public function test_admin_seo_rbac_robots_txt_and_security_headers_are_enforced(): void
    {
        // Sales agent CANNOT access SEO Hub or create redirects
        $this->actingAs($this->salesAgent)->get('/admin/seo')->assertForbidden();
        $this->actingAs($this->salesAgent)->post('/admin/seo/redirects', [
            'source_url' => '/hack',
            'destination_url' => '/projects',
            'redirect_type' => '301',
        ])->assertForbidden();

        // Admin dashboard sends no-store + X-Robots-Tag: noindex, and SEO panels render cleanly on Blog & Project forms
        $adminRes = $this->actingAs($this->superAdmin)->get('/admin/seo');
        $adminRes->assertOk();
        $adminRes->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->assertStringContainsString('no-store', (string) $adminRes->headers->get('Cache-Control'));

        $this->actingAs($this->superAdmin)->get('/admin/blog/create')->assertOk()->assertSee('Enterprise SEO');
        $this->actingAs($this->superAdmin)->get('/admin/projects/create')->assertOk()->assertSee('Enterprise SEO');

        // Custom robots.txt & Google verification tags work cleanly
        $this->actingAs($this->superAdmin)->put('/admin/seo/global', [
            'default_title_ar' => 'مِلك',
            'default_title_en' => 'MELK',
            'og_type' => 'website',
            'google_site_verification' => 'verify-melk-12345',
            'robots_index' => '1',
            'robots_follow' => '1',
        ])->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertSee('name="google-site-verification" content="verify-melk-12345"', false);

        $this->actingAs($this->superAdmin)->put('/admin/seo/technical', [
            'sitemap_enabled' => '1',
            'custom_robots_txt' => "User-agent: *\nDisallow: /admin/\nDisallow: /private/",
        ])->assertRedirect();

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /private/', false);

        // Tampered non-existent project_id on public lead form is rejected with 422 (never 500)
        $this->postJson('/leads', [
            'full_name' => 'أحمد علي',
            'phone' => '01012345678',
            'project_id' => 999999,
        ])->assertStatus(422)->assertJsonValidationErrors('project_id');
    }

    public function test_smart_advanced_filters_work_across_all_admin_indexes_and_lead_registrations(): void
    {
        // Create 2 distinct leads from different forms
        $this->postJson('/leads', [
            'full_name' => 'أحمد محمود',
            'phone' => '01011112222',
            'preferred_city' => 'الشيخ زايد',
            'budget_tier' => '2-3 مليون',
            'calculator_budget_egp' => 3000000,
            'property_type' => 'apartment',
            'target_timeline' => 'soon',
            'source_page' => 'landing_form',
            'utm_source' => 'facebook',
        ])->assertCreated();

        $this->postJson('/leads', [
            'full_name' => 'سارة إبراهيم',
            'phone' => '01122223333',
            'preferred_city' => 'التجمع الخامس',
            'budget_tier' => 'أكثر من 3 مليون',
            'property_type' => 'villa',
            'target_timeline' => 'within_year',
            'source_page' => 'contact',
            'utm_source' => 'google',
        ])->assertCreated();

        // Filter registrations by form source_page + property_type + has_calculator
        $filtered = $this->actingAs($this->superAdmin)->get('/admin/leads?source_page=landing_form&property_type=apartment&has_calculator=1&utm_source=facebook');
        $filtered->assertOk();
        $filtered->assertSee('أحمد محمود');
        $filtered->assertDontSee('سارة إبراهيم');

        // Filter by contact form
        $contactOnly = $this->actingAs($this->superAdmin)->get('/admin/leads?source_page=contact&budget_tier='.urlencode('أكثر من 3 مليون'));
        $contactOnly->assertOk();
        $contactOnly->assertSee('سارة إبراهيم');
        $contactOnly->assertDontSee('أحمد محمود');

        // Verify ALL other Admin index smart filters render cleanly (HTTP 200)
        $this->actingAs($this->superAdmin)->get('/admin/projects?q=melk&status=published&is_featured=1&sort=progress')->assertOk();
        $this->actingAs($this->superAdmin)->get('/admin/blog?q=test&status=published&robots_index=1&sort=views')->assertOk();
        $this->actingAs($this->superAdmin)->get('/admin/testimonials?q=client&provider=youtube&status=active')->assertOk();
        $this->actingAs($this->superAdmin)->get('/admin/faqs?q=melk&status=active')->assertOk();
        $this->actingAs($this->superAdmin)->get('/admin/housing-models?q=tower&status=active')->assertOk();
        $this->actingAs($this->superAdmin)->get('/admin/users?q=admin&role=super_admin&status=active')->assertOk();
        $this->actingAs($this->superAdmin)->get('/admin/audit-logs?action=lead&date_from=2026-01-01')->assertOk();
        $this->actingAs($this->superAdmin)->get('/admin/seo?tab=redirects&rq=old&rtype=301&rstatus=active')->assertOk();
    }
}
