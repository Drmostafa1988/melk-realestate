<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Models\AdminNotification;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\Lead;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\DynamicMailConfigService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class Phase6EmailHubAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_lead_with_optional_email_triggers_bilingual_welcome_admin_email_and_live_notification(): void
    {
        $project = Project::query()->where('slug', 'melk-october-b2-31')->firstOrFail();

        // English lead with optional email + XSS attempt in name (unique phone not in demo seeder)
        $res = $this->postJson('/leads', [
            'full_name' => 'Omar <script>alert(1)</script> Hassan',
            'phone' => '01055443322',
            'email' => 'omar.hassan@example.com',
            'preferred_city' => 'New October',
            'project_id' => $project->id,
            'target_timeline' => 'soon',
            'source_page' => 'project_page',
            'locale' => 'en',
        ]);

        $res->assertCreated()->assertJson(['ok' => true]);

        $lead = Lead::query()->where('email', 'omar.hassan@example.com')->firstOrFail();
        $this->assertSame('omar.hassan@example.com', $lead->email);

        // Welcome email logged in English with XSS escaped & zero Laravel leakage
        $welcomeLog = EmailLog::query()
            ->where('template_key', 'client_lead_welcome')
            ->where('lead_id', $lead->id)
            ->firstOrFail();

        $this->assertSame('sent', $welcomeLog->status);
        $this->assertSame('en', $welcomeLog->locale);
        $this->assertStringNotContainsString('<script>alert(1)</script>', (string) $welcomeLog->body_html);
        $this->assertStringContainsString('&lt;script&gt;', (string) $welcomeLog->body_html);
        $this->assertStringNotContainsString('Regards, Laravel', (string) $welcomeLog->body_html);

        // Admin alert email logged
        $this->assertTrue(
            EmailLog::query()->where('template_key', 'admin_new_lead')->where('lead_id', $lead->id)->where('status', 'sent')->exists()
        );

        // Live Bell Notification delivered to Super Admin & Sales Manager ONLY (NOT Sales Agent!)
        $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();
        $manager = User::query()->where('email', 'sales.manager@melkrealestate.eg')->firstOrFail();
        $agent = User::query()->where('email', 'sales.agent@melkrealestate.eg')->firstOrFail();

        $this->assertTrue(AdminNotification::query()->where('user_id', $superAdmin->id)->where('type', 'lead_hot')->where('entity_id', $lead->id)->exists());
        $this->assertTrue(AdminNotification::query()->where('user_id', $manager->id)->where('type', 'lead_hot')->where('entity_id', $lead->id)->exists());
        $this->assertFalse(AdminNotification::query()->where('user_id', $agent->id)->where('entity_id', $lead->id)->exists());
    }

    public function test_phone_only_hero_lead_can_receive_email_later_in_crm_and_send_brochure(): void
    {
        $admin = User::query()->where('is_super_admin', true)->firstOrFail();
        $project = Project::query()->where('slug', 'melk-october-b2-31')->firstOrFail();

        // Hero lead submits phone only (no email)
        $this->postJson('/leads', [
            'full_name' => 'أحمد سمير',
            'phone' => '01122334455',
            'source_page' => 'hero',
            'locale' => 'ar',
        ])->assertCreated();

        $lead = Lead::query()->where('phone', '01122334455')->firstOrFail();
        $this->assertNull($lead->email);

        // Sales captures email during phone call and sends manual brochure email directly from Lead CRM page
        $this->actingAs($admin)->post("/admin/leads/{$lead->id}/send-email", [
            'recipient_email' => 'ahmed.samir@example.com',
            'template_key' => 'manual_project_brochure',
            'project_id' => $project->id,
            'locale' => 'ar',
            'custom_note' => 'سعدت بمكالمتك اليوم ومرفق لك البروشور.',
            'attach_brochure' => '1',
        ])->assertRedirect();

        $lead->refresh();
        $this->assertSame('ahmed.samir@example.com', $lead->email);
        $this->assertNotNull($lead->contacted_at);

        $manualLog = EmailLog::query()->where('lead_id', $lead->id)->where('trigger_type', 'manual')->firstOrFail();
        $this->assertSame('sent', $manualLog->status);
        $this->assertNotNull($manualLog->attachment_name);
        $this->assertStringContainsString('brochure.pdf', (string) $manualLog->attachment_name);
    }

    public function test_dynamic_mail_config_encrypts_smtp_password_and_preserves_it_when_blank(): void
    {
        $admin = User::query()->where('is_super_admin', true)->firstOrFail();

        $this->actingAs($admin)->put('/admin/emails/config', [
            'master_enabled' => '1',
            'driver' => 'smtp',
            'host' => 'smtp.hostinger.com',
            'port' => 465,
            'encryption' => 'ssl',
            'username' => 'info@melkrealestate.eg',
            'password' => 'SuperSecretSmtp#99',
            'from_name' => 'مِلك العقارية',
            'from_address' => 'info@melkrealestate.eg',
            'reply_to_address' => 'info@melkrealestate.eg',
            'admin_recipients_text' => 'admin@melkrealestate.eg, sales@melkrealestate.eg',
            'notify_assigned_agent' => '1',
        ])->assertRedirect('/admin/emails?tab=config');

        $rawSetting = SiteSetting::query()->where('key', 'mail')->firstOrFail();
        $rawJson = json_encode($rawSetting->value);
        $this->assertStringNotContainsString('SuperSecretSmtp#99', (string) $rawJson);

        $mailConfig = app(DynamicMailConfigService::class);
        $this->assertTrue($mailConfig->hasPassword());
        $this->assertSame('SuperSecretSmtp#99', $mailConfig->decryptedPassword());

        // Saving again with empty password preserves existing encrypted password
        $this->actingAs($admin)->put('/admin/emails/config', [
            'master_enabled' => '1',
            'driver' => 'log',
            'host' => 'smtp.hostinger.com',
            'port' => 465,
            'encryption' => 'ssl',
            'username' => 'info@melkrealestate.eg',
            'password' => '',
            'from_name' => 'مِلك العقارية',
            'from_address' => 'info@melkrealestate.eg',
            'admin_recipients_text' => 'admin@melkrealestate.eg',
        ])->assertRedirect('/admin/emails?tab=config');

        $this->assertSame('SuperSecretSmtp#99', $mailConfig->decryptedPassword());

        // HTML view never leaks decrypted password
        $this->actingAs($admin)->get('/admin/emails?tab=config')
            ->assertOk()
            ->assertDontSee('SuperSecretSmtp#99');
    }

    public function test_rbac_and_idor_protect_email_hub_lead_emails_and_notifications(): void
    {
        $admin = User::query()->where('is_super_admin', true)->firstOrFail();
        $agent = User::query()->where('email', 'sales.agent@melkrealestate.eg')->firstOrFail();

        // Sales agent blocked from Email Hub entirely
        $this->actingAs($agent)->get('/admin/emails')->assertForbidden();
        $this->actingAs($agent)->put('/admin/emails/config', ['driver' => 'log'])->assertForbidden();
        $this->actingAs($agent)->post('/admin/emails/test', ['test_email' => 'x@example.com'])->assertForbidden();

        // Sales agent blocked from sending manual email to another user's lead (IDOR)
        $otherLead = Lead::query()->where('assigned_to', $admin->id)->firstOrFail();
        $this->actingAs($agent)->post("/admin/leads/{$otherLead->id}/send-email", [
            'recipient_email' => 'victim@example.com',
            'template_key' => 'manual_followup',
            'locale' => 'ar',
        ])->assertForbidden();

        // Create notification belonging to Super Admin; Sales Agent MUST get 403 on markRead & destroy (IDOR)
        $adminNotif = AdminNotification::query()->create([
            'user_id' => $admin->id,
            'type' => 'lead_created',
            'severity' => 'success',
            'title' => 'إشعار خاص بالمدير',
            'body' => 'محتوى خاص',
        ]);

        $this->actingAs($agent)->postJson("/admin/notifications/{$adminNotif->id}/read")->assertForbidden();
        $this->actingAs($agent)->delete("/admin/notifications/{$adminNotif->id}")->assertForbidden();

        // Assign a lead to Sales Agent -> triggers live notification & automated email to Agent
        $this->actingAs($admin)->patch("/admin/leads/{$otherLead->id}", [
            'status' => LeadStatus::Contacted->value,
            'priority' => 'warm',
            'assigned_to' => $agent->id,
        ])->assertRedirect();

        $this->assertTrue(
            AdminNotification::query()->where('user_id', $agent->id)->where('type', 'lead_assigned')->where('entity_id', $otherLead->id)->exists()
        );
        $this->assertTrue(
            EmailLog::query()->where('template_key', 'agent_lead_assigned')->where('recipient_email', $agent->email)->exists()
        );

        // Agent polls own notifications cleanly
        $this->actingAs($agent)->getJson('/admin/notifications/poll')
            ->assertOk()
            ->assertJsonPath('unread_count', 1);
    }

    public function test_team_welcome_email_redacts_plaintext_password_from_email_logs(): void
    {
        $admin = User::query()->where('is_super_admin', true)->firstOrFail();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'م. طارق منصور',
            'email' => 'tarek.mansour@melkrealestate.eg',
            'phone' => '01066554433',
            'password' => 'MelkTempPass99!',
            'role' => 'sales_agent',
            'is_active' => '1',
            'send_welcome_email' => '1',
        ])->assertRedirect();

        $log = EmailLog::query()
            ->where('template_key', 'team_user_welcome')
            ->where('recipient_email', 'tarek.mansour@melkrealestate.eg')
            ->firstOrFail();

        $this->assertSame('sent', $log->status);
        $this->assertSame('[REDACTED_CREDENTIALS]', $log->body_html);
        $this->assertStringNotContainsString('MelkTempPass99!', (string) json_encode($log->toArray()));
    }

    public function test_brochure_download_creates_throttled_notification_and_public_views_use_melk_brand_whatsapp(): void
    {
        $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();

        // Download brochure twice rapidly -> only 1 throttled notification
        $this->get('/projects/melk-october-b2-31/brochure')->assertOk();
        $this->get('/projects/melk-october-b2-31/brochure')->assertOk();

        $count = AdminNotification::query()
            ->where('user_id', $superAdmin->id)
            ->where('type', 'brochure_downloaded')
            ->count();
        $this->assertSame(1, $count);

        // Verify zero default WhatsApp green (#25D366) on public pages
        $this->get('/')->assertOk()->assertDontSee('#25D366');
        $this->get('/contact')->assertOk()->assertDontSee('#25D366');
        $this->get('/projects/melk-october-b2-31')->assertOk()->assertDontSee('#25D366');
    }

    public function test_template_studio_preview_update_and_reset_work_cleanly(): void
    {
        $admin = User::query()->where('is_super_admin', true)->firstOrFail();
        $this->actingAs($admin)->get('/admin/emails?tab=templates')->assertOk();

        $template = EmailTemplate::query()->where('key', 'client_lead_welcome')->firstOrFail();

        $this->actingAs($admin)->postJson("/admin/emails/templates/{$template->id}/preview", [
            'locale' => 'ar',
            'subject' => 'أهلاً {client_name}',
            'body' => 'مرحباً بك في **مِلك** يا {client_name}.',
        ])->assertOk()->assertJsonFragment(['subject' => 'أهلاً أحمد محمود السعيد']);

        $this->actingAs($admin)->put("/admin/emails/templates/{$template->id}", [
            'is_active' => '1',
            'subject_ar' => 'عنوان مخصص جديد {client_name}',
            'body_ar' => 'محتوى مخصص جديد {client_name}',
        ])->assertRedirect();

        $this->assertSame('عنوان مخصص جديد {client_name}', $template->fresh()->subject_ar);

        $this->actingAs($admin)->post("/admin/emails/templates/{$template->id}/reset")->assertRedirect();
        $this->assertStringContainsString('أهلاً بك في مِلك', $template->fresh()->subject_ar);
    }
}
