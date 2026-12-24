<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Phase1FrontendEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_homepage_renders_transparency_section_popup_scroll_fab_and_fixed_video_modal(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('id="transparency"', false);
        $response->assertSee('id="melk-scroll-fab"', false);
        $response->assertSee('closeVideoModal()', false);
        $response->assertSee('closeTransparencyPopup()', false);
        $response->assertSee('بوابة الملاك');
        $response->assertSee('الشفافية');
    }

    public function test_english_homepage_renders_transparency_section_and_scroll_fab(): void
    {
        $response = $this->get('/en');

        $response->assertOk();
        $response->assertSee('id="transparency"', false);
        $response->assertSee('id="melk-scroll-fab"', false);
        $response->assertSee('Owners Portal');
        $response->assertSee('Transparency');
    }

    public function test_leads_can_be_submitted_from_transparency_section_and_popup(): void
    {
        $res1 = $this->postJson('/leads', [
            'full_name' => 'أحمد الشفافية',
            'phone' => '01012345671',
            'source_page' => 'transparency_section',
            'locale' => 'ar',
        ]);
        $res1->assertCreated()->assertJson(['ok' => true]);

        $res2 = $this->postJson('/leads', [
            'full_name' => 'منى الشفافية',
            'phone' => '01012345672',
            'source_page' => 'transparency_popup',
            'locale' => 'ar',
        ]);
        $res2->assertCreated()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('leads', ['phone' => '01012345671', 'source_page' => 'transparency_section']);
        $this->assertDatabaseHas('leads', ['phone' => '01012345672', 'source_page' => 'transparency_popup']);
    }

    public function test_admin_can_update_transparency_cms_and_toggle_popup(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('super_admin');

        $this->actingAs($admin)
            ->get('/admin/content?tab=transparency')
            ->assertOk()
            ->assertSee('الشفافية الكاملة');

        $payload = [
            'tr_show_section' => '1',
            'tr_popup_enabled' => '0',
            'tr_eyebrow_ar' => '١٠ / شفافية مِلك',
            'tr_eyebrow_en' => '10 / MELK Transparency',
            'tr_title_ar' => 'عنوان الشفافية المحدث',
            'tr_title_en' => 'Updated Transparency Title',
            'tr_badge_ar' => 'شفافية 100%',
            'tr_badge_en' => '100% Transparent',
            'tr_cta_primary_ar' => 'سجّل الآن',
            'tr_cta_primary_en' => 'Join Now',
            'tr_cta_portal_ar' => 'بوابة الملاك',
            'tr_cta_portal_en' => 'Owners Portal',
            'tr_pillars' => [
                ['ar_t' => 'ركيزة 1', 'ar_d' => 'وصف 1', 'en_t' => 'Pillar 1', 'en_d' => 'Desc 1'],
                ['ar_t' => 'ركيزة 2', 'ar_d' => 'وصف 2', 'en_t' => 'Pillar 2', 'en_d' => 'Desc 2'],
                ['ar_t' => 'ركيزة 3', 'ar_d' => 'وصف 3', 'en_t' => 'Pillar 3', 'en_d' => 'Desc 3'],
                ['ar_t' => 'ركيزة 4', 'ar_d' => 'وصف 4', 'en_t' => 'Pillar 4', 'en_d' => 'Desc 4'],
            ],
            'tr_popup_badge_ar' => 'ضمان مِلك',
            'tr_popup_badge_en' => 'MELK Guarantee',
            'tr_popup_title_ar' => 'عنوان نافذة الشفافية',
            'tr_popup_title_en' => 'Popup Title',
            'tr_popup_body_ar' => 'نص نافذة الشفافية.',
            'tr_popup_body_en' => 'Popup body copy.',
            'tr_popup_cta_primary_ar' => 'اكتشف الشفافية',
            'tr_popup_cta_primary_en' => 'Explore',
            'tr_popup_cta_secondary_ar' => 'سجّل الآن',
            'tr_popup_cta_secondary_en' => 'Register',
        ];

        $this->actingAs($admin)
            ->put('/admin/content/transparency', $payload)
            ->assertRedirect('/admin/content?tab=transparency');

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('عنوان الشفافية المحدث');
        $home->assertSee('transparencyPopupEnabled: false', false);
        $home->assertDontSee('عنوان نافذة الشفافية');
    }
}
