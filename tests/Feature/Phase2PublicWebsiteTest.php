<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BlogPostStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\BlogPost;
use App\Models\Project;
use Database\Seeders\MelkDemoSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Phase2PublicWebsiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(MelkDemoSeeder::class);
    }

    public function test_arabic_default_and_english_public_pages_render_with_correct_direction_and_headers(): void
    {
        $arHome = $this->get('/');
        $arHome->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('المعادلة التي تستحق أن تراها')
            ->assertSee('اسمعها منهم.')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $enHome = $this->get('/en');
        $enHome->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('The Equation Worth Seeing')
            ->assertSee('Hear It From Them.')
            ->assertSee('/en/projects', false);

        // Canonical Arabic redirect
        $this->get('/ar')->assertRedirect('/')->assertStatus(301);
        $this->get('/ar/projects')->assertRedirect('/projects')->assertStatus(301);

        $this->get('/projects')->assertOk()->assertSee('المشاريع الحالية')->assertSee('المشاريع السابقة');
        $this->get('/en/projects')->assertOk()->assertSee('Current Projects')->assertSee('Completed Projects');
        $this->get('/projects/melk-october-b2-31')->assertOk()->assertSee('B2-31');
        $this->get('/en/projects/melk-october-b2-31')->assertOk()->assertSee('B2-31');
        $this->get('/blog')->assertOk();
        $this->get('/en/blog')->assertOk();
        $this->get('/blog/how-owners-union-saves-up-to-55-percent')->assertOk();
        $this->get('/contact')->assertOk();
        $this->get('/en/contact')->assertOk();
    }

    public function test_draft_projects_and_future_scheduled_blog_posts_return_404_and_never_appear_in_sitemap(): void
    {
        Project::query()->create([
            'slug' => 'hidden-draft-tower',
            'type' => ProjectType::Current,
            'status' => ProjectStatus::Draft,
            'title' => ['ar' => 'برج سري مسودة', 'en' => 'Secret Draft Tower'],
        ]);

        BlogPost::query()->create([
            'slug' => 'future-scheduled-post',
            'title' => ['ar' => 'مقال مستقبلي', 'en' => 'Future Scheduled Post'],
            'content' => ['ar' => '<p>محتوى</p>', 'en' => '<p>Content</p>'],
            'status' => BlogPostStatus::Scheduled,
            'published_at' => now()->addDays(5),
        ]);

        $this->get('/projects/hidden-draft-tower')->assertNotFound();
        $this->get('/blog/future-scheduled-post')->assertNotFound();

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOk()
            ->assertSee('melk-october-b2-31')
            ->assertDontSee('hidden-draft-tower')
            ->assertDontSee('future-scheduled-post');

        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin');
    }

    public function test_public_lead_endpoint_captures_lead_and_blocks_honeypot_bots(): void
    {
        // Bot filling hidden honeypot field must be rejected with 422
        $botRes = $this->postJson('/leads', [
            'full_name' => 'Spam Bot',
            'phone' => '01099999999',
            'website_url' => 'https://spam.example.com',
        ]);
        $botRes->assertUnprocessable();

        // Legitimate visitor submission
        $okRes = $this->postJson('/leads', [
            'full_name' => 'كريم محمد',
            'phone' => '01066554433',
            'preferred_city' => 'أكتوبر الجديدة',
            'budget_tier' => '2-3 مليون',
            'calculator_budget_egp' => 3000000,
            'property_type' => 'apartment',
            'target_timeline' => 'soon',
            'source_page' => 'calculator',
            'utm_source' => 'facebook',
            'utm_campaign' => 'melk_test',
            'locale' => 'ar',
        ]);

        $okRes->assertCreated()->assertJson(['ok' => true]);
        $this->assertDatabaseHas('leads', [
            'phone_normalized' => '201066554433',
            'utm_source' => 'facebook',
            'utm_campaign' => 'melk_test',
            'calculator_budget_egp' => 3000000,
            'calculator_estimated_saving_egp' => 1650000,
        ]);
    }
}
