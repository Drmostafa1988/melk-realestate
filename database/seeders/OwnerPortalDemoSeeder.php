<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\MemberPayment;
use App\Models\PortalMember;
use App\Models\Project;
use App\Models\ProjectIssue;
use App\Models\ProjectIssueComment;
use App\Models\ProjectLedgerEntry;
use App\Models\ProjectMembership;
use App\Models\ProjectStage;
use App\Models\ProjectUnion;
use Illuminate\Database\Seeder;

final class OwnerPortalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $project = Project::query()->published()->ordered()->first();
        if (! $project) {
            return;
        }

        $union = ProjectUnion::query()->firstOrCreate(
            ['project_id' => $project->id],
            [
                'union_name_ar' => 'اتحاد ملاك ' . $project->getTranslation('title', 'ar'),
                'union_name_en' => $project->getTranslation('title', 'en') . ' Owners Union',
                'bank_name' => 'البنك التجاري الدولي — CIB',
                'bank_account_masked' => 'EG•• •••• •••• 4821',
                'auditor_name' => 'مكتب النخبة للمحاسبة والمراجعة القانونية',
                'supervision_fee_percent' => 10.00,
                'withdrawal_penalty_percent' => 20.00,
                'total_pool_egp' => 10000000,
                'target_members_count' => 10,
                'site_location_url' => $project->map_link_url ?: 'https://maps.google.com/?q=30.0131,30.9718',
                'governance_notes_ar' => 'الحساب البنكي مخصص بالكامل لهذا البرج فقط ولا يُصرف منه أي مبلغ إلا بمستخلص هندسي معتمد من الاستشاري ومراقب الحسابات.',
                'governance_notes_en' => 'This bank escrow is exclusively dedicated to this building and disbursed solely via auditor-approved certificates.',
                'is_active' => true,
            ]
        );

        $stagesSeed = [
            ['sort' => 1, 'ar' => 'شراء الأرض وتسجيل الملكية باسم الشركاء', 'en' => 'Land Acquisition & Co-Ownership Deed', 'status' => 'completed', 'pct' => 100, 'planned' => 3000000, 'actual' => 2950000, 'desc_ar' => 'تم شراء قطعة الأرض وسداد الثمن كاملاً وإثبات ملكية الشركاء العشرة في العقد المسجل.', 'video' => null],
            ['sort' => 2, 'ar' => 'التراخيص الهندسية والموافقات الرسمية', 'en' => 'Engineering Permits & Approvals', 'status' => 'completed', 'pct' => 100, 'planned' => 450000, 'actual' => 420000, 'desc_ar' => 'تم إصدار رخصة البناء المعتمدة والرسومات الإنشائية والمعمارية من جهاز المدينة.', 'video' => null],
            ['sort' => 3, 'ar' => 'أعمال الحفر والجسات والأساسات', 'en' => 'Excavation & Structural Foundations', 'status' => 'completed', 'pct' => 100, 'planned' => 1500000, 'actual' => 1450000, 'desc_ar' => 'تم الانتهاء من أعمال الحفر والإحلال وصب اللبشة المسلحة وعزل الأساسات بالكامل.', 'video' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ'],
            ['sort' => 4, 'ar' => 'أعمدة وسقف الدور الأول والمتكرر', 'en' => 'First & Typical Floors Structure', 'status' => 'in_progress', 'pct' => 65, 'planned' => 2800000, 'actual' => 1180000, 'desc_ar' => 'تم صب أعمدة وسقف الدور الأرضي والأول وجارٍ تجهيز شدة الدور الثاني بإشراف الاستشاري.', 'video' => null],
            ['sort' => 5, 'ar' => 'المباني والواجهات والمصعد والتسليم', 'en' => 'Masonry, Facade, Elevator & Handover', 'status' => 'upcoming', 'pct' => 0, 'planned' => 2250000, 'actual' => 0, 'desc_ar' => 'أعمال المباني والواجهات المعمارية وتركيب المصعد والمرافق تمهيداً للتسليم.', 'video' => null],
        ];

        $stageModels = [];
        foreach ($stagesSeed as $st) {
            $stageModels[$st['sort']] = ProjectStage::query()->firstOrCreate(
                ['project_union_id' => $union->id, 'sort_order' => $st['sort']],
                [
                    'title_ar' => $st['ar'],
                    'title_en' => $st['en'],
                    'description_ar' => $st['desc_ar'],
                    'status' => $st['status'],
                    'completion_percent' => $st['pct'],
                    'planned_cost_egp' => $st['planned'],
                    'actual_cost_egp' => $st['actual'],
                    'video_url' => $st['video'],
                ]
            );
        }

        // Demo Co-Owner Account (idempotent)
        $demoMember = PortalMember::query()->firstOrCreate(
            ['phone_normalized' => '201099887766'],
            [
                'name' => 'د. مصطفى الكريمي',
                'email' => 'owner@melkrealestate.eg',
                'phone' => '01099887766',
                'preferred_locale' => 'ar',
                'password' => 'Melk@2026!Owner',
                'must_change_password' => false,
                'is_active' => true,
            ]
        );

        $membership = ProjectMembership::query()->firstOrCreate(
            ['project_union_id' => $union->id, 'portal_member_id' => $demoMember->id],
            [
                'unit_label' => 'الدور الثاني — شقة 201',
                'floor_label' => 'الدور الثاني',
                'area_sqm' => 155,
                'total_share_egp' => 1350000,
                'joined_at' => now()->subMonths(4)->toDateString(),
                'next_payment_due_date' => now()->addDays(25)->toDateString(),
                'next_payment_amount_egp' => 150000,
                'status' => 'active',
            ]
        );

        if ($membership->payments()->count() === 0) {
            MemberPayment::query()->create([
                'project_membership_id' => $membership->id,
                'project_stage_id' => $stageModels[1]->id ?? null,
                'title_ar' => 'الدفعة الأولى — المساهمة في ثمن شراء الأرض',
                'title_en' => 'Payment #1 — Land Acquisition Share',
                'amount_egp' => 300000,
                'paid_at' => now()->subMonths(4)->toDateString(),
                'payment_method' => 'bank_transfer',
                'reference_no' => 'CIB-2026-101',
                'status' => 'confirmed',
            ]);
            MemberPayment::query()->create([
                'project_membership_id' => $membership->id,
                'project_stage_id' => $stageModels[3]->id ?? null,
                'title_ar' => 'الدفعة الثانية — أعمال الحفر والأساسات',
                'title_en' => 'Payment #2 — Excavation & Foundations',
                'amount_egp' => 200000,
                'paid_at' => now()->subMonths(2)->toDateString(),
                'payment_method' => 'bank_transfer',
                'reference_no' => 'CIB-2026-214',
                'status' => 'confirmed',
            ]);
            MemberPayment::query()->create([
                'project_membership_id' => $membership->id,
                'project_stage_id' => $stageModels[4]->id ?? null,
                'title_ar' => 'الدفعة الثالثة — صب خرسانة الدور الأول',
                'title_en' => 'Payment #3 — First Floor Concrete Slab',
                'amount_egp' => 150000,
                'paid_at' => now()->subDays(18)->toDateString(),
                'payment_method' => 'instapay',
                'reference_no' => 'IP-2026-884',
                'status' => 'confirmed',
            ]);
        }

        if ($union->ledgerEntries()->count() === 0) {
            ProjectLedgerEntry::query()->create([
                'project_union_id' => $union->id,
                'project_stage_id' => $stageModels[1]->id ?? null,
                'entry_type' => 'disbursement',
                'title_ar' => 'سداد كامل ثمن قطعة الأرض ورسوم التسجيل الرسمي',
                'title_en' => 'Full Land Acquisition & Official Registration',
                'vendor_or_party' => 'جهاز المدينة / ملاك الأرض الأصليين',
                'amount_egp' => 2950000,
                'entry_date' => now()->subMonths(4)->toDateString(),
                'reference_no' => 'CERT-001',
                'approved_by_auditor' => true,
            ]);
            ProjectLedgerEntry::query()->create([
                'project_union_id' => $union->id,
                'project_stage_id' => $stageModels[3]->id ?? null,
                'entry_type' => 'disbursement',
                'title_ar' => 'مستخلص #2 — الحفر والإحلال وصب اللبشة المسلحة',
                'title_en' => 'Certificate #2 — Excavation & Raft Foundation',
                'vendor_or_party' => 'شركة البنيان للمقاولات الهندسية',
                'amount_egp' => 1450000,
                'entry_date' => now()->subMonths(2)->toDateString(),
                'reference_no' => 'CERT-002',
                'approved_by_auditor' => true,
            ]);
            ProjectLedgerEntry::query()->create([
                'project_union_id' => $union->id,
                'project_stage_id' => $stageModels[4]->id ?? null,
                'entry_type' => 'disbursement',
                'title_ar' => 'مستخلص #3 — توريد حديد التسليح وصب سقف الدور الأول',
                'title_en' => 'Certificate #3 — Steel Supply & First Floor Slab',
                'vendor_or_party' => 'التعاقد المباشر مع المصنع (بسعر الجملة)',
                'amount_egp' => 1180000,
                'entry_date' => now()->subDays(15)->toDateString(),
                'reference_no' => 'CERT-003',
                'approved_by_auditor' => true,
            ]);
        }

        if ($union->issues()->count() === 0) {
            $issue1 = ProjectIssue::query()->create([
                'project_union_id' => $union->id,
                'title_ar' => 'مقارنة 3 عروض مباشرة لتوريد وتركيب المصعد الكهربائي',
                'title_en' => 'Comparing 3 Direct Factory Quotes for Building Elevator',
                'description_ar' => 'تم الحصول على 3 عروض أسعار مباشرة من موردين معتمدين (ماكينة إيطالي بحمولة 6 أفراد) بدون وسطاء — نرجو مراجعة الخيارات وإبداء الرأي قبل الترسية.',
                'proposed_solution_ar' => 'توصي الإدارة الهندسية بالعرض رقم (2) لتوفيره 95,000 ج.م مع ضمان صيانة مجانية لمدة سنتين.',
                'category' => 'procurement',
                'priority' => 'important',
                'status' => 'discussing',
            ]);

            ProjectIssueComment::query()->create([
                'project_issue_id' => $issue1->id,
                'portal_member_id' => $demoMember->id,
                'body' => 'العرض الثاني ممتاز جداً خاصة مع سنتين صيانة مجانية، أؤيد الترسية عليه.',
                'is_official_decision' => false,
            ]);

            ProjectIssue::query()->create([
                'project_union_id' => $union->id,
                'title_ar' => 'الشراء المجمّع لحديد التسليح والأسمنت لمرحلتي الدور الثاني والثالث',
                'title_en' => 'Bulk Factory Steel & Cement Purchase for Floors 2 & 3',
                'description_ar' => 'بسبب توقع تحرك أسعار الحديد الشهر القادم، تم طرح خيار حجز الكمية بالكامل الآن بسعر المصنع لتثبيت التكلفة وحماية ميزانية الشركاء.',
                'proposed_solution_ar' => 'تم الاتفاق بالإجماع وحجز الكمية بالكامل بتوفير فعلي قدره 140,000 ج.م على إجمالي تكلفة البرج.',
                'category' => 'financial',
                'priority' => 'important',
                'status' => 'resolved',
                'resolved_at' => now()->subDays(10),
            ]);
        }
    }
}
