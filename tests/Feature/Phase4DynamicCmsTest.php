<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\HousingModel;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class Phase4DynamicCmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_update_inner_pages_and_hero_dynamically_with_instant_public_reflection(): void
    {
        $admin = User::query()->where('is_super_admin', true)->firstOrFail();

        $this->actingAs($admin)->put('/admin/content/inner_pages', [
            'p_proj_eyebrow_ar' => 'فرص ملك الحصرية',
            'p_proj_eyebrow_en' => 'MELK Exclusive Opportunities',
            'p_proj_title_ar' => 'مشاريعنا العقارية المميزة',
            'p_proj_title_en' => 'Our Signature Projects',
            'p_proj_subtitle_ar' => 'وصف ديناميك كامل لصفحة المشاريع.',
            'p_proj_subtitle_en' => 'Full dynamic subtitle for projects page.',
            'p_proj_tab_current_ar' => 'حالي',
            'p_proj_tab_current_en' => 'Open Now',
            'p_proj_tab_completed_ar' => 'سابق',
            'p_proj_tab_completed_en' => 'Delivered',
            'p_proj_related_ar' => 'فرص مشابهة لك',
            'p_proj_related_en' => 'Similar Projects',

            'p_blog_eyebrow_ar' => 'مقالات ملك',
            'p_blog_eyebrow_en' => 'MELK Articles',
            'p_blog_title_ar' => 'الدليل العقاري الذكي',
            'p_blog_title_en' => 'Smart Real Estate Guide',
            'p_blog_subtitle_ar' => 'محتوى تثقيفي ديناميك.',
            'p_blog_subtitle_en' => 'Dynamic educational articles.',
            'p_blog_cta_title_ar' => 'جاهز تبدأ؟',
            'p_blog_cta_title_en' => 'Ready to start?',
            'p_blog_cta_sub_ar' => 'سجل الآن وتواصل معنا.',
            'p_blog_cta_sub_en' => 'Register and talk to us.',

            'p_contact_eyebrow_ar' => 'تواصل فوري',
            'p_contact_eyebrow_en' => 'Direct Contact',
            'p_contact_title_ar' => 'كلم فريق ملك الاستشاري الآن',
            'p_contact_title_en' => 'Talk to MELK Advisors Today',
            'p_contact_subtitle_ar' => 'فريقنا جاهز للرد على استفساراتك يومياً.',
            'p_contact_subtitle_en' => 'Our advisory team is ready daily.',
            'p_contact_btn_ar' => 'أرسل طلبك',
            'p_contact_btn_en' => 'Submit Inquiry',
        ])->assertRedirect('/admin/content?tab=inner_pages');

        $this->get('/projects')->assertOk()->assertSee('مشاريعنا العقارية المميزة');
        $this->get('/en/projects')->assertOk()->assertSee('Our Signature Projects');
        $this->get('/blog')->assertOk()->assertSee('الدليل العقاري الذكي');
        $this->get('/contact')->assertOk()->assertSee('كلم فريق ملك الاستشاري الآن');
        $this->get('/en/contact')->assertOk()->assertSee('Talk to MELK Advisors Today');
    }

    public function test_smart_cms_validation_blocks_oversized_titles_and_descriptions(): void
    {
        $admin = User::query()->where('is_super_admin', true)->firstOrFail();

        $this->actingAs($admin)->put('/admin/content/inner_pages', [
            'p_contact_title_ar' => str_repeat('ت', 120), // exceeds max 70
        ])->assertSessionHasErrors('p_contact_title_ar');
    }

    public function test_housing_models_switch_from_grid_to_slider_when_fourth_card_is_added_and_rbac_is_enforced(): void
    {
        Storage::fake('public');
        $admin = User::query()->where('is_super_admin', true)->firstOrFail();
        $agent = User::query()->where('email', 'sales.agent@melkrealestate.eg')->firstOrFail();

        // Sales Agent MUST be blocked from CMS & Housing Models
        $this->actingAs($agent)->get('/admin/content')->assertForbidden();
        $this->actingAs($agent)->get('/admin/housing-models')->assertForbidden();

        // Initially 3 seeded cards -> Grid layout (no slider arrows)
        $this->assertSame(3, HousingModel::query()->active()->count());
        $this->get('/')->assertOk()->assertSee('برج سكني')->assertDontSee('snap-x snap-mandatory', false);

        // Add 4th card -> automatically switches to Smart Slider
        $fakeImg = UploadedFile::fake()->image('duplex.jpg', 800, 500);
        $this->actingAs($admin)->post('/admin/housing-models', [
            'badge_ar' => 'عائلي واسع',
            'title_ar' => 'تاون هاوس تشاركي',
            'title_en' => 'Cooperative Townhouse',
            'description_ar' => 'وحدات تاون هاوس بحديقة خاصة وتصميم حديث بسعر التكلفة.',
            'image_file' => $fakeImg,
        ])->assertRedirect();

        $this->assertSame(4, HousingModel::query()->active()->count());
        $this->get('/')
            ->assertOk()
            ->assertSee('تاون هاوس تشاركي')
            ->assertSee('snap-x snap-mandatory', false);
    }
}
