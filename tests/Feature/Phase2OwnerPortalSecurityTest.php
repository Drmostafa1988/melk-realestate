<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\AdminNotification;
use App\Models\EmailLog;
use App\Models\MemberPayment;
use App\Models\PortalMember;
use App\Models\Project;
use App\Models\ProjectIssue;
use App\Models\ProjectLedgerEntry;
use App\Models\ProjectMembership;
use App\Models\ProjectUnion;
use App\Models\ProjectUnionDocument;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class Phase2OwnerPortalSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function makeProject(string $slug, string $code): Project
    {
        return Project::query()->create([
            'slug' => $slug,
            'code' => $code,
            'type' => ProjectType::Current->value,
            'status' => ProjectStatus::Published->value,
            'title' => ['ar' => 'مشروع ' . $code, 'en' => 'Project ' . $code],
            'city' => ['ar' => 'أكتوبر الجديدة', 'en' => 'New October'],
        ]);
    }

    public function test_rbac_blocks_sales_agent_and_content_editor_from_admin_portal_routes(): void
    {
        $agent = User::factory()->create(['is_active' => true]);
        $agent->assignRole('sales_agent');

        $editor = User::factory()->create(['is_active' => true]);
        $editor->assignRole('content_editor');

        $this->actingAs($agent)->get('/admin/portal/unions')->assertForbidden();
        $this->actingAs($agent)->get('/admin/portal/members')->assertForbidden();
        $this->actingAs($editor)->get('/admin/portal/unions')->assertForbidden();
        $this->actingAs($editor)->get('/admin/portal/members')->assertForbidden();

        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('super_admin');
        $this->actingAs($admin)->get('/admin/portal/unions')->assertOk();
        $this->actingAs($admin)->get('/admin/portal/members')->assertOk();
    }

    public function test_admin_creates_union_and_member_with_whatsapp_flash_and_redacted_email_log(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('super_admin');
        $project = $this->makeProject('wadi-nile', 'MELK-WN-01');

        $this->actingAs($admin)
            ->post('/admin/portal/unions', [
                'project_id' => $project->id,
                'union_name_ar' => 'اتحاد ملاك برج وادي النيل',
                'bank_name' => 'CIB',
                'bank_account_masked' => 'EG••4821',
                'auditor_name' => 'مكتب النخبة',
                'total_pool_egp' => 10000000,
                'target_members_count' => 10,
                'seed_default_stages' => '1',
            ])
            ->assertRedirect();

        $union = ProjectUnion::query()->where('project_id', $project->id)->firstOrFail();
        $this->assertSame(5, $union->stages()->count());

        $secretTempPass = 'MelkSecret#987';
        $res = $this->actingAs($admin)->post('/admin/portal/members', [
            'name' => 'د. مصطفى الشريك',
            'phone' => '01099112233',
            'email' => 'owner.test@example.com',
            'password' => $secretTempPass,
            'project_union_id' => $union->id,
            'unit_label' => 'شقة 201',
            'total_share_egp' => 1350000,
            'send_welcome_email' => '1',
        ]);

        $res->assertRedirect('/admin/portal/members');
        $res->assertSessionHas('portal_credentials_flash');
        $flash = session('portal_credentials_flash');
        $this->assertStringContainsString('https://wa.me/201099112233', $flash['whatsapp_url']);

        // Verify plaintext password is NEVER persisted in email_logs
        $log = EmailLog::query()->where('recipient_email', 'owner.test@example.com')->latest('id')->first();
        if ($log !== null) {
            $this->assertStringNotContainsString($secretTempPass, (string) $log->body_html);
        }
    }

    public function test_member_guard_isolation_and_login_by_email_or_phone(): void
    {
        $member = PortalMember::query()->create([
            'name' => 'شريك اختبار',
            'email' => 'partner@example.com',
            'phone' => '01122334455',
            'phone_normalized' => '201122334455',
            'password' => 'Partner@2026!',
            'is_active' => true,
        ]);

        // Unauthenticated visitor to /portal is redirected to /portal/login (NOT /admin/login)
        $this->get('/portal')->assertRedirect('/portal/login');

        // Login by phone works
        $this->post('/portal/login', [
            'identifier' => '01122334455',
            'password' => 'Partner@2026!',
        ])->assertRedirect('/portal');

        $this->assertAuthenticatedAs($member, 'member');
        $this->get('/portal')->assertOk()->assertSee('شريك اختبار');

        // Strict guard isolation: Authenticated member CANNOT access /admin!
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_strict_cross_union_and_cross_member_idor_isolation_and_privacy(): void
    {
        Storage::fake('local');

        $p1 = $this->makeProject('tower-one', 'MELK-T1');
        $p2 = $this->makeProject('tower-two', 'MELK-T2');

        $u1 = ProjectUnion::query()->create([
            'project_id' => $p1->id,
            'union_name_ar' => 'اتحاد البرج الأول',
            'total_pool_egp' => 10000000,
            'target_members_count' => 10,
        ]);
        $u2 = ProjectUnion::query()->create([
            'project_id' => $p2->id,
            'union_name_ar' => 'اتحاد البرج الثاني',
            'total_pool_egp' => 8000000,
            'target_members_count' => 8,
        ]);

        $memberA = PortalMember::query()->create([
            'name' => 'مالك أ',
            'email' => 'a@example.com',
            'phone' => '01011111111',
            'phone_normalized' => '201011111111',
            'password' => 'Pass@1234',
            'is_active' => true,
        ]);
        $memberB = PortalMember::query()->create([
            'name' => 'مالك ب السري',
            'email' => 'secret.b@example.com',
            'phone' => '01022222222',
            'phone_normalized' => '201022222222',
            'password' => 'Pass@1234',
            'is_active' => true,
        ]);

        // Both in u1 (for privacy check), only B in u2 (for cross-union IDOR check)
        $msA = ProjectMembership::query()->create([
            'project_union_id' => $u1->id,
            'portal_member_id' => $memberA->id,
            'unit_label' => 'شقة 101',
            'total_share_egp' => 1000000,
            'status' => 'active',
        ]);
        $msB1 = ProjectMembership::query()->create([
            'project_union_id' => $u1->id,
            'portal_member_id' => $memberB->id,
            'unit_label' => 'شقة 102',
            'total_share_egp' => 1000000,
            'status' => 'active',
        ]);
        ProjectMembership::query()->create([
            'project_union_id' => $u2->id,
            'portal_member_id' => $memberB->id,
            'unit_label' => 'شقة 501',
            'total_share_egp' => 2000000,
            'status' => 'active',
        ]);

        Storage::disk('local')->put('private_portal/receipts/b.pdf', '%PDF-1.4 test');
        $paymentB = MemberPayment::query()->create([
            'project_membership_id' => $msB1->id,
            'title_ar' => 'دفعة خاصة بالمالك ب',
            'amount_egp' => 250000,
            'paid_at' => now()->toDateString(),
            'receipt_path' => 'private_portal/receipts/b.pdf',
            'status' => 'confirmed',
        ]);

        Storage::disk('local')->put('private_portal/ledger/u2.pdf', '%PDF-1.4 test');
        $ledgerU2 = ProjectLedgerEntry::query()->create([
            'project_union_id' => $u2->id,
            'entry_type' => 'disbursement',
            'title_ar' => 'مستخلص البرج الثاني',
            'amount_egp' => 500000,
            'entry_date' => now()->toDateString(),
            'attachment_path' => 'private_portal/ledger/u2.pdf',
        ]);

        Storage::disk('local')->put('private_portal/documents/u2.pdf', '%PDF-1.4 test');
        $docU2 = ProjectUnionDocument::query()->create([
            'project_union_id' => $u2->id,
            'title_ar' => 'عقد أرض البرج الثاني',
            'category' => 'contract',
            'file_path' => 'private_portal/documents/u2.pdf',
        ]);

        $issueU2 = ProjectIssue::query()->create([
            'project_union_id' => $u2->id,
            'title_ar' => 'موضوع خاص بالبرج الثاني',
            'description_ar' => 'تفاصيل البرج الثاني',
            'category' => 'engineering',
            'status' => 'discussing',
        ]);

        // 1. Member A CANNOT download Member B's receipt (403)
        $this->actingAs($memberA, 'member')
            ->get("/portal/payments/{$paymentB->id}/receipt")
            ->assertForbidden();

        // 2. Member A CANNOT download Union 2 ledger attachment or document (403)
        $this->actingAs($memberA, 'member')
            ->get("/portal/unions/{$u2->id}/ledger/{$ledgerU2->id}/attachment")
            ->assertForbidden();
        $this->actingAs($memberA, 'member')
            ->get("/portal/unions/{$u2->id}/documents/{$docU2->id}")
            ->assertForbidden();

        // 3. Member A CANNOT post issue or comment on Union 2 (403)
        $this->actingAs($memberA, 'member')
            ->post("/portal/unions/{$u2->id}/issues", [
                'title_ar' => 'محاولة اختراق',
                'description_ar' => 'محاولة نشر في اتحاد آخر',
                'category' => 'general',
            ])->assertForbidden();
        $this->actingAs($memberA, 'member')
            ->post("/portal/unions/{$u2->id}/issues/{$issueU2->id}/comments", [
                'body' => 'تعليق غير مصرح به',
            ])->assertForbidden();

        // 4. Member A viewing Union 1 Roster sees Member B's name/unit ONLY (NEVER phone or email!)
        $rosterPage = $this->actingAs($memberA, 'member')->get("/portal?union={$u1->id}&tab=union");
        $rosterPage->assertOk()
            ->assertSee('مالك ب السري')
            ->assertSee('شقة 102')
            ->assertDontSee('01022222222')
            ->assertDontSee('secret.b@example.com');

        // 5. Member A posting on THEIR OWN union notifies super_admin immediately
        $admin = User::query()->where('email', env('MELK_ADMIN_EMAIL', 'admin@melkrealestate.eg'))->firstOrFail();
        $this->actingAs($memberA, 'member')
            ->post("/portal/unions/{$u1->id}/issues", [
                'title_ar' => 'مقترح تشطيب الواجهة الرئيسية',
                'description_ar' => 'نقترح مقارنة عرضين لواجهة الحجر الهاشمي.',
                'category' => 'engineering',
            ])->assertRedirect();

        $this->assertDatabaseHas('admin_notifications', [
            'user_id' => $admin->id,
            'type' => 'portal_issue_created',
        ]);

        // 6. Red-Hat Lifecycle Check: Deactivated union or suspended membership immediately revokes downloads & actions!
        $u1->update(['is_active' => false]);
        $this->actingAs($memberA, 'member')
            ->post("/portal/unions/{$u1->id}/issues", [
                'title_ar' => 'محاولة بعد الإيقاف',
                'description_ar' => 'يجب أن تُرفض فوراً',
                'category' => 'general',
            ])->assertForbidden();

        $u1->update(['is_active' => true]);
        Storage::disk('local')->put('private_portal/receipts/a.pdf', '%PDF-1.4 test');
        $paymentA = MemberPayment::query()->create([
            'project_membership_id' => $msA->id,
            'title_ar' => 'دفعة المالك أ',
            'amount_egp' => 100000,
            'paid_at' => now()->toDateString(),
            'receipt_path' => 'private_portal/receipts/a.pdf',
            'status' => 'confirmed',
        ]);
        $this->actingAs($memberA, 'member')
            ->get("/portal/payments/{$paymentA->id}/receipt")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $msA->update(['status' => 'suspended']);
        $this->actingAs($memberA, 'member')
            ->get("/portal/payments/{$paymentA->id}/receipt")
            ->assertForbidden();
    }

    public function test_portal_login_hardening_headers_robots_honeypot_normalized_rate_limit_and_safe_redirect(): void
    {
        $member = PortalMember::query()->create([
            'name' => 'مالك مؤمن',
            'email' => 'secure.owner@example.com',
            'phone' => '01088776655',
            'phone_normalized' => '201088776655',
            'password' => 'StrongPass@2026!',
            'is_active' => true,
        ]);

        // 1. Private no-store & noindex headers on /portal/login
        $loginPage = $this->get('/portal/login');
        $loginPage->assertOk();
        $loginPage->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->assertStringContainsString('no-store', (string) $loginPage->headers->get('Cache-Control'));

        // 2. robots.txt explicitly disallows /portal
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /portal');

        // 3. Honeypot blocks automated bots even with valid credentials
        $this->post('/portal/login', [
            'identifier' => '01088776655',
            'password' => 'StrongPass@2026!',
            'company_website' => 'https://bot-spam.example',
        ])->assertSessionHasErrors('identifier');
        $this->assertGuest('member');

        // 4. Cross-area intended URL (/admin/leads) is ignored; redirects cleanly to /portal
        $this->withSession(['url.intended' => 'http://localhost/admin/leads'])
            ->post('/portal/login', [
                'identifier' => 'secure.owner@example.com',
                'password' => 'StrongPass@2026!',
            ])->assertRedirect('/portal');

        $this->post('/portal/logout')->assertRedirect('/portal/login');

        // 5. Phone-format brute-force bypass is blocked after 5 attempts across varied formats
        $variants = ['01088776655', '+201088776655', '00201088776655', '010 8877 6655', '٠١٠٨٨٧٧٦٦٥٥'];
        foreach ($variants as $v) {
            $this->post('/portal/login', [
                'identifier' => $v,
                'password' => 'WrongPass123',
            ])->assertSessionHasErrors('identifier');
        }

        // 6th attempt even with CORRECT password is now locked out by normalized rate limiter!
        $this->post('/portal/login', [
            'identifier' => '01088776655',
            'password' => 'StrongPass@2026!',
        ])->assertSessionHasErrors('identifier');
        $this->assertGuest('member');
    }
}
