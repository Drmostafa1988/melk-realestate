<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\BlogPostStatus;
use App\Enums\LeadPriority;
use App\Enums\LeadStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\PropertyType;
use App\Enums\TargetTimeline;
use App\Enums\UnitAvailability;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\HousingModel;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Project;
use App\Models\ProjectMedia;
use App\Models\ProjectUnit;
use App\Models\ProjectUpdate;
use App\Models\User;
use App\Models\VideoTestimonial;
use App\Services\SettingsService;
use App\Support\DemoVisualGenerator;
use Illuminate\Database\Seeder;

final class MelkDemoSeeder extends Seeder
{
    public function run(): void
    {
        /** @var SettingsService $settings */
        $settings = app(SettingsService::class);
        $defaults = $settings->defaults();
        $defaults['contact']['phone_primary'] = '01095544332';
        $defaults['contact']['whatsapp_number'] = '201095544332';
        $defaults['contact']['map_link_url'] = 'https://maps.google.com/?q=30.0131,30.9718';
        $defaults['contact']['map_embed_url'] = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d55293.8!2d30.94!3d30.01!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMzDCsDAwJzQ3LjIiTiAzMMKwNTgnMTguNSJF!5e0!3m2!1sar!2seg!4v1700000000000';
        $defaults['social'] = [
            'facebook' => 'https://facebook.com/melkrealestateeg',
            'instagram' => 'https://instagram.com/melkrealestateeg',
            'youtube' => 'https://youtube.com/@melkrealestateeg',
            'tiktok' => '',
            'linkedin' => 'https://linkedin.com/company/melkrealestateeg',
        ];
        foreach ($defaults as $key => $value) {
            if (\App\Models\SiteSetting::query()->where('key', $key)->doesntExist()) {
                $settings->put($key, $key, $value);
            }
        }

        // Ensure dynamic CMS content (including First 100 Accordion descriptions) is seeded idempotently
        /** @var \App\Services\PageContentService $pageContent */
        $pageContent = app(\App\Services\PageContentService::class);
        $pageContent->mergeAndSave($pageContent->all());

        $admin = User::query()->where('is_super_admin', true)->first();
        $agent = User::query()->where('email', 'sales.agent@melkrealestate.eg')->first();

        // 1. Current Projects (3 Realistic Egyptian Union Projects with Covers, Galleries, Floor Plans & PDF Brochures)
        $currentProjects = [
            [
                'slug' => 'melk-october-b2-31',
                'code' => 'B2-31',
                'type' => ProjectType::Current,
                'status' => ProjectStatus::Published,
                'title' => ['ar' => 'مِلك أكتوبر 1 — عمارة B2-31', 'en' => 'MELK October 1 — Building B2-31'],
                'subtitle' => [
                    'ar' => 'عمارة سكنية ضمن مبادرة «شقة بسعر التكلفة» في الحي الثاني بأكتوبر الجديدة، تسليم خلال سنتين.',
                    'en' => 'Residential union building under the Home-at-Cost initiative in District 2, New October City.',
                ],
                'initiative_badge' => ['ar' => 'مبادرة شقة بسعر التكلفة', 'en' => 'Home at Cost Initiative'],
                'city' => ['ar' => 'أكتوبر الجديدة', 'en' => 'New October'],
                'district' => ['ar' => 'الحي الثاني', 'en' => 'District 2'],
                'address' => ['ar' => 'الحي الثاني، قطعة B2-31، مدينة أكتوبر الجديدة، الجيزة', 'en' => 'Plot B2-31, District 2, New October City, Giza'],
                'building_summary' => [
                    'ar' => 'بدروم جراجات، ودور أرضي، وثلاثة أدوار متكررة، وغرف سطح بنسبة 75%. شقتين في كل دور بإجمالي 10 وحدات سكنية بتصميم واجهات مودرن ومدخل رخام فاخر ومصعد.',
                    'en' => 'Underground garage basement, ground floor, 3 typical floors, and 75% roof rooms. 2 apartments per floor (10 residences total) with modern facades and elevator.',
                ],
                'apartments_summary' => [
                    'ar' => 'الأدوار المتكررة: شقق 155 م² و 172 م². الدور الأرضي: شقق 145 م² بحديقة خاصة 80 م². كل وحدة تضم ريسبشن وسفرة، مطبخ، و3 غرف نوم منهم غرفة ماستر بحمام ودريسنج.',
                    'en' => 'Typical floors: 155 sqm & 172 sqm. Ground floor: 145 sqm with 80 sqm private garden. Each unit offers reception & dining, kitchen, and 3 bedrooms including a master suite.',
                ],
                'current_stage_title' => ['ar' => 'أعمال الحفر والأساسات', 'en' => 'Excavation & Foundation Works'],
                'current_stage_description' => [
                    'ar' => 'تم استخراج الرخصة والتصميمات الهندسية وتصريح الحفر، وانتهت أعمال الحفر وجارٍ تجهيز صبة العادية والأساسات. موعد التسليم المستهدف: ديسمبر 2027.',
                    'en' => 'Building permit, architectural drawings, and excavation completed. Concrete foundation preparation is underway. Target handover: December 2027.',
                ],
                'completion_percentage' => 22,
                'expected_delivery_date' => '2027-12-15',
                'starting_area_sqm' => 145,
                'max_area_sqm' => 172,
                'total_units' => 10,
                'available_units' => 3,
                'youtube_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
                'map_link_url' => 'https://maps.google.com/?q=29.9381,30.8920',
                'map_embed_url' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d55293.8!2d30.89!3d29.94!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMjnCsDU2JzE3LjIiTiAzMMKwNTMnMzEuMiJF!5e0!3m2!1sar!2seg!4v1700000000001',
                'is_featured' => true,
                'sort_order' => 1,
                'palette' => [[18, 65, 45], [215, 236, 167]],
                'units' => [
                    ['label' => ['ar' => 'شقة الدور الأرضي بحديقة خاصة', 'en' => 'Ground Floor with Private Garden'], 'floor_type' => ['ar' => 'الدور الأرضي', 'en' => 'Ground Floor'], 'area_sqm' => 145, 'garden_area_sqm' => 80, 'rooms_count' => 3, 'bathrooms_count' => 2, 'specs_summary' => ['ar' => 'ريسبشن قطعتين + 3 غرف نوم منهم ماستر + حديقة 80 م² بمدخل خاص', 'en' => '2-piece reception + 3 bedrooms (1 master) + 80 sqm private garden'], 'availability_status' => UnitAvailability::Available],
                    ['label' => ['ar' => 'شقة دور متكرر — نموذج أ', 'en' => 'Typical Floor — Type A'], 'floor_type' => ['ar' => 'الأدوار المتكررة (1-3)', 'en' => 'Typical Floors (1-3)'], 'area_sqm' => 155, 'garden_area_sqm' => null, 'rooms_count' => 3, 'bathrooms_count' => 2, 'specs_summary' => ['ar' => 'تراس واسع على الواجهة + ريسبشن وسفرة + مطبخ + 3 غرف نوم', 'en' => 'Front terrace + reception & dining + kitchen + 3 bedrooms'], 'availability_status' => UnitAvailability::Available],
                    ['label' => ['ar' => 'شقة دور متكرر — نموذج ب (ناصية)', 'en' => 'Typical Floor — Type B (Corner)'], 'floor_type' => ['ar' => 'الأدوار المتكررة (1-3)', 'en' => 'Typical Floors (1-3)'], 'area_sqm' => 172, 'garden_area_sqm' => null, 'rooms_count' => 3, 'bathrooms_count' => 3, 'specs_summary' => ['ar' => 'ناصية بحرية + ماستر بدريسنج وحمام خاص + غرفة معيشة منفصلة', 'en' => 'North corner unit + master with dressing + separate living room'], 'availability_status' => UnitAvailability::Reserved],
                ],
                'updates' => [
                    ['title' => ['ar' => 'إصدار التراخيص وتصريح الحفر', 'en' => 'Permits & Excavation Approval'], 'description' => ['ar' => 'اعتماد الرسومات الهندسية واستلام رخصة البناء الرسمية من جهاز المدينة.', 'en' => 'Engineering blueprints approved and official building license issued.'], 'progress_percentage' => 10, 'milestone_date' => '2026-09-10'],
                    ['title' => ['ar' => 'الانتهاء من أعمال الحفر والإحلال', 'en' => 'Excavation & Soil Replacement Complete'], 'description' => ['ar' => 'اكتمال الحفر بالكامل واختبار التربة بإشراف المكتب الاستشاري.', 'en' => 'Full excavation and geotechnical testing signed off by supervising consultant.'], 'progress_percentage' => 22, 'milestone_date' => '2026-11-28'],
                ],
            ],
            [
                'slug' => 'melk-zayed-b7-54',
                'code' => 'B7-54',
                'type' => ProjectType::Current,
                'status' => ProjectStatus::Published,
                'title' => ['ar' => 'مِلك توسعات زايد — عمارة B7-54', 'en' => 'MELK New Zayed — Building B7-54'],
                'subtitle' => [
                    'ar' => 'اتحاد ملاك متكامل بتوسعات الشيخ زايد، خصوصية عالية وواجهات معمارية هادئة بسعر التكلفة.',
                    'en' => 'Boutique owners-union residence in New Zayed Extensions with tranquil architecture at true cost.',
                ],
                'initiative_badge' => ['ar' => 'اتحاد ملاك — المرحلة الثانية', 'en' => 'Owners Union — Phase 2'],
                'city' => ['ar' => 'الشيخ زايد الجديدة', 'en' => 'New Sheikh Zayed'],
                'district' => ['ar' => 'الحزام الأخضر — حوض 7', 'en' => 'Green Belt — Basin 7'],
                'address' => ['ar' => 'الحزام الأخضر، الشيخ زايد الجديدة، الجيزة', 'en' => 'Green Belt, New Sheikh Zayed, Giza'],
                'building_summary' => [
                    'ar' => 'عمارة عائلية منخفضة الكثافة: بدروم جراج ومخازن + أرضي + دورين متكررين + روف، بإجمالي 8 وحدات فقط لخصوصية فائقة.',
                    'en' => 'Low-density family building: garage basement + ground + 2 floors + roof — only 8 residences total for privacy.',
                ],
                'apartments_summary' => [
                    'ar' => 'مساحات تبدأ من 163 م² وحتى 195 م² بتراسات مفتوحة وإطلالة خضراء.',
                    'en' => 'Spacious 163 sqm to 195 sqm layouts featuring open terraces and greenery views.',
                ],
                'current_stage_title' => ['ar' => 'الهيكل الخرساني — صب سقف الدور الأول', 'en' => 'Concrete Structure — First Floor Slab'],
                'current_stage_description' => [
                    'ar' => 'تم الانتهاء من الأساسات وأعمدة البدروم والأرضي وجارٍ تجهيز شدة سقف الدور الأول بنظام شفافية كامل للمصروفات.',
                    'en' => 'Foundations, basement, and ground columns finished; first-floor slab formwork in progress with open expense ledger.',
                ],
                'completion_percentage' => 42,
                'expected_delivery_date' => '2027-08-01',
                'starting_area_sqm' => 163,
                'max_area_sqm' => 195,
                'total_units' => 8,
                'available_units' => 2,
                'map_link_url' => 'https://maps.google.com/?q=30.0560,30.9460',
                'map_embed_url' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d55293.8!2d30.946!3d30.056!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMzDCsDAzJzIxLjYiTiAzMMKwNTYnNDUuNiJF!5e0!3m2!1sar!2seg!4v1700000000002',
                'is_featured' => true,
                'sort_order' => 2,
                'palette' => [[24, 78, 56], [222, 225, 208]],
                'units' => [
                    ['label' => ['ar' => 'شقة متكرر بتراس بانورامي', 'en' => 'Typical Floor with Panoramic Terrace'], 'floor_type' => ['ar' => 'الدور الأول والثاني', 'en' => '1st & 2nd Floors'], 'area_sqm' => 163, 'garden_area_sqm' => null, 'rooms_count' => 3, 'bathrooms_count' => 2, 'specs_summary' => ['ar' => 'تراس 18 م² + 3 غرف نوم + مطبخ أمريكي أو مغلق حسب اختيار المالك', 'en' => '18 sqm terrace + 3 bedrooms + customizable kitchen layout'], 'availability_status' => UnitAvailability::Available],
                    ['label' => ['ar' => 'دوبلكس أرضي بحديقة خاصة', 'en' => 'Ground Duplex with Private Garden'], 'floor_type' => ['ar' => 'أرضي + بدروم', 'en' => 'Ground + Garden Level'], 'area_sqm' => 195, 'garden_area_sqm' => 95, 'rooms_count' => 4, 'bathrooms_count' => 3, 'specs_summary' => ['ar' => 'مدخل مستقل + حديقة خاصة 95 م² + 4 غرف نوم', 'en' => 'Private entrance + 95 sqm garden + 4 bedrooms'], 'availability_status' => UnitAvailability::Available],
                ],
                'updates' => [
                    ['title' => ['ar' => 'صب سقف البدروم والأرضي', 'en' => 'Basement & Ground Slab Poured'], 'description' => ['ar' => 'نجاح اختبارات تكسير المكعبات الخرسانية بنسبة مطابقة 100%.', 'en' => 'Concrete cube compression tests passed at 100% compliance.'], 'progress_percentage' => 42, 'milestone_date' => '2026-12-05'],
                ],
            ],
            [
                'slug' => 'melk-new-cairo-c4-18',
                'code' => 'C4-18',
                'type' => ProjectType::Current,
                'status' => ProjectStatus::Published,
                'title' => ['ar' => 'مِلك بيت الوطن — التجمع الخامس C4-18', 'en' => 'MELK Beit Al Watan — New Cairo C4-18'],
                'subtitle' => [
                    'ar' => 'تكوين مجموعة البداية لمشروع بيت الوطن بالتجمع الخامس — وفر حتى 55% من سعر السوق.',
                    'en' => 'Forming the founding owners group in Beit Al Watan, New Cairo — save up to 55% vs market.',
                ],
                'initiative_badge' => ['ar' => 'مفتوح لتسجيل مجموعة البداية', 'en' => 'Founding Group Open'],
                'city' => ['ar' => 'القاهرة الجديدة', 'en' => 'New Cairo'],
                'district' => ['ar' => 'بيت الوطن — الحي الرابع', 'en' => 'Beit Al Watan — District 4'],
                'address' => ['ar' => 'الحي الرابع، بيت الوطن، القاهرة الجديدة', 'en' => 'District 4, Beit Al Watan, New Cairo'],
                'building_summary' => [
                    'ar' => 'قطعة أرض ناصية على شارع رئيسي، بدروم + أرضي + 3 أدوار متكررة، 2 شقة بالدور بتقسيم هندسي مثالي بدون مساحات مهدرة.',
                    'en' => 'Corner plot on main avenue, basement + ground + 3 floors, 2 zero-waste architectural apartments per floor.',
                ],
                'apartments_summary' => [
                    'ar' => 'مساحات عائلية من 160 م² إلى 185 م² بواجهات حجر هاشمي وزجاج مزدوج عازل للحرارة.',
                    'en' => 'Family layouts from 160 sqm to 185 sqm with double-glazed thermal facades.',
                ],
                'current_stage_title' => ['ar' => 'اكتمال التصميمات وتكوين الاتحاد', 'en' => 'Architectural Design & Union Formation'],
                'current_stage_description' => [
                    'ar' => 'جارٍ استكمال مجموعة الملاك واعتماد الرسومات النهائية تمهيداً لفتح الحساب البنكي الموحد والبدء في التراخيص.',
                    'en' => 'Completing the founding owners group and finalizing architectural drawings ahead of unified bank account opening.',
                ],
                'completion_percentage' => 12,
                'expected_delivery_date' => '2028-06-01',
                'starting_area_sqm' => 160,
                'max_area_sqm' => 185,
                'total_units' => 10,
                'available_units' => 5,
                'map_link_url' => 'https://maps.google.com/?q=30.0450,31.5400',
                'map_embed_url' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d55293.8!2d31.540!3d30.045!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMzDCsDAyJzQyLjAiTiAzMcKwMzInMjQuMCJF!5e0!3m2!1sar!2seg!4v1700000000003',
                'is_featured' => true,
                'sort_order' => 3,
                'palette' => [[15, 55, 42], [215, 236, 167]],
                'units' => [
                    ['label' => ['ar' => 'شقة واجهة رئيسية', 'en' => 'Main Facade Apartment'], 'floor_type' => ['ar' => 'أدوار متكررة', 'en' => 'Typical Floors'], 'area_sqm' => 170, 'garden_area_sqm' => null, 'rooms_count' => 3, 'bathrooms_count' => 2, 'specs_summary' => ['ar' => 'ريسبشن 3 قطع + 3 غرف نوم + 2 حمام + بلكونة واسعة', 'en' => '3-piece reception + 3 bedrooms + 2 bathrooms + spacious balcony'], 'availability_status' => UnitAvailability::Available],
                ],
                'updates' => [],
            ],
        ];

        $seededProjects = [];
        foreach ($currentProjects as $pData) {
            $units = $pData['units'];
            $updates = $pData['updates'];
            $palette = $pData['palette'];
            unset($pData['units'], $pData['updates'], $pData['palette']);

            $coverPath = DemoVisualGenerator::ensureArchitecturalImage(
                "seed-demo/projects/{$pData['slug']}-cover.webp",
                $pData['code'].' — '.$pData['city']['en'],
                $pData['district']['en'].' | Build at Cost',
                $palette[0],
                $palette[1]
            );
            $brochurePath = DemoVisualGenerator::ensurePdfBrochure(
                "seed-demo/brochures/{$pData['slug']}.pdf",
                $pData['code'],
                $pData['title']['en']
            );

            $project = Project::query()->updateOrCreate(
                ['slug' => $pData['slug']],
                array_merge($pData, [
                    'cover_image' => $coverPath,
                    'cover_webp' => $coverPath,
                    'brochure_path' => $brochurePath,
                    'published_at' => now()->subDays(10),
                ])
            );
            $seededProjects[] = $project;

            if ($project->media()->where('collection', 'gallery')->count() < 2) {
                $g1 = DemoVisualGenerator::ensureArchitecturalImage(
                    "seed-demo/projects/{$pData['slug']}-facade.webp",
                    $pData['code'].' Facade View',
                    'Modern Architectural Elevation',
                    [20, 62, 44],
                    [215, 236, 167]
                );
                $g2 = DemoVisualGenerator::ensureArchitecturalImage(
                    "seed-demo/projects/{$pData['slug']}-interior.webp",
                    $pData['code'].' Interior Design',
                    'Spacious Reception & Natural Light',
                    [24, 68, 50],
                    [215, 236, 167]
                );
                $fp1 = DemoVisualGenerator::ensureArchitecturalImage(
                    "seed-demo/projects/{$pData['slug']}-floorplan.webp",
                    $pData['code'].' Typical Floor Plan',
                    '155 - 172 SQM Layout Blueprint',
                    [16, 46, 35],
                    [215, 236, 167],
                    1200,
                    850,
                    true
                );

                ProjectMedia::query()->firstOrCreate(
                    ['project_id' => $project->id, 'collection' => 'gallery', 'file_path' => $g1],
                    [
                        'webp_path' => $g1,
                        'caption' => ['ar' => 'الواجهة المعمارية الحديثة للعمارة', 'en' => 'Modern Architectural Facade'],
                        'alt_text' => ['ar' => 'الواجهة الرئيسية', 'en' => 'Main Facade'],
                        'sort_order' => 1,
                    ]
                );
                ProjectMedia::query()->firstOrCreate(
                    ['project_id' => $project->id, 'collection' => 'gallery', 'file_path' => $g2],
                    [
                        'webp_path' => $g2,
                        'caption' => ['ar' => 'تصميم داخلي رحب بإضاءة طبيعية مميزة', 'en' => 'Spacious Interior With Natural Light'],
                        'alt_text' => ['ar' => 'تصميم داخلي', 'en' => 'Interior Design'],
                        'sort_order' => 2,
                    ]
                );
                ProjectMedia::query()->firstOrCreate(
                    ['project_id' => $project->id, 'collection' => 'floor_plan', 'file_path' => $fp1],
                    [
                        'webp_path' => $fp1,
                        'caption' => ['ar' => 'المخطط الهندسي للأدوار المتكررة (3 غرف + ريسبشن)', 'en' => 'Typical Floor Architectural Blueprint'],
                        'alt_text' => ['ar' => 'مخطط الدور المتكرر', 'en' => 'Typical Floor Plan'],
                        'sort_order' => 1,
                    ]
                );
            }

            if ($project->units()->count() === 0) {
                foreach ($units as $idx => $unit) {
                    ProjectUnit::query()->create(array_merge($unit, [
                        'project_id' => $project->id,
                        'sort_order' => $idx + 1,
                    ]));
                }
            }

            if ($project->updates()->count() === 0) {
                foreach ($updates as $idx => $upd) {
                    ProjectUpdate::query()->create(array_merge($upd, [
                        'project_id' => $project->id,
                        'sort_order' => $idx + 1,
                    ]));
                }
            }
        }

        // 2. Completed / Past Projects (3 Realistic Track Record Projects)
        $completedProjects = [
            [
                'slug' => 'past-october-paradise-7-buildings',
                'code' => 'PAST-01',
                'type' => ProjectType::Completed,
                'status' => ProjectStatus::Published,
                'title' => ['ar' => 'عمارات التوسعات الشمالية — 6 أكتوبر', 'en' => 'Northern Extensions Residences — 6th October'],
                'subtitle' => [
                    'ar' => 'تنفيذ وتسليم 7 عمارات سكنية بنظام التكلفة التشاركية بالتوسعات الشمالية.',
                    'en' => 'Delivered 7 cooperative residential buildings in Northern Extensions, 6th of October.',
                ],
                'city' => ['ar' => '6 أكتوبر', 'en' => '6th of October'],
                'completion_period_label' => ['ar' => '2019 – 2022', 'en' => '2019 – 2022'],
                'completion_percentage' => 100,
                'total_units' => 56,
                'available_units' => 0,
                'is_featured' => true,
                'sort_order' => 10,
            ],
            [
                'slug' => 'past-hadayek-october-cluster',
                'code' => 'PAST-02',
                'type' => ProjectType::Completed,
                'status' => ProjectStatus::Published,
                'title' => ['ar' => 'مجمع حدائق أكتوبر السكني', 'en' => 'Hadayek October Residential Cluster'],
                'subtitle' => [
                    'ar' => 'إشراف وتنفيذ هياكل خرسانية وتشطيبات واجهات لـ 12 عمارة سكنية متكاملة.',
                    'en' => 'Structural execution and facade finishing for 12 complete residential buildings.',
                ],
                'city' => ['ar' => 'حدائق أكتوبر', 'en' => 'Hadayek October'],
                'completion_period_label' => ['ar' => '2021 – 2024', 'en' => '2021 – 2024'],
                'completion_percentage' => 100,
                'total_units' => 96,
                'available_units' => 0,
                'is_featured' => true,
                'sort_order' => 11,
            ],
            [
                'slug' => 'past-zayed-family-villas',
                'code' => 'PAST-03',
                'type' => ProjectType::Completed,
                'status' => ProjectStatus::Published,
                'title' => ['ar' => 'مجموعة فيلات العائلات — السياحية الثالثة', 'en' => 'Family Villas Collection — 3rd Tourist District'],
                'subtitle' => [
                    'ar' => 'تنفيذ وتسليم 4 فيلات عائلية مستقلة بتكلفة بناء فعلية وشفافية كاملة.',
                    'en' => 'Executed and handed over 4 standalone family villas at verified construction cost.',
                ],
                'city' => ['ar' => 'الشيخ زايد', 'en' => 'Sheikh Zayed'],
                'completion_period_label' => ['ar' => '2022 – 2025', 'en' => '2022 – 2025'],
                'completion_percentage' => 100,
                'total_units' => 4,
                'available_units' => 0,
                'is_featured' => true,
                'sort_order' => 12,
            ],
        ];

        foreach ($completedProjects as $cp) {
            $coverPath = DemoVisualGenerator::ensureArchitecturalImage(
                "seed-demo/projects/{$cp['slug']}-cover.webp",
                $cp['code'].' — Delivered '.$cp['completion_period_label']['en'],
                $cp['city']['en'].' | 100% Handed Over',
                [28, 60, 46],
                [215, 236, 167]
            );
            Project::query()->updateOrCreate(
                ['slug' => $cp['slug']],
                array_merge($cp, [
                    'cover_image' => $coverPath,
                    'cover_webp' => $coverPath,
                    'published_at' => now()->subMonths(6),
                ])
            );
        }

        // 2b. Housing Models (Dynamic Real-Photo Architectural Cards — Grid for <=3, Auto-Slider for 4+)
        if (HousingModel::query()->count() === 0) {
            $housingModels = [
                [
                    'badge' => ['ar' => 'نموذج تشاركي', 'en' => 'Cooperative Model'],
                    'title' => ['ar' => 'برج سكني', 'en' => 'Residential Tower'],
                    'description' => ['ar' => 'للعائلات التي تبحث عن شقق فسيحة بسعر التكلفة في موقع حيوي قريب من الخدمات.', 'en' => 'For families seeking spacious apartments at true cost in prime urban neighborhoods.'],
                    'file' => 'seed-demo/models/tower.webp',
                    'sort_order' => 1,
                ],
                [
                    'badge' => ['ar' => 'خصوصية أعلى', 'en' => 'Higher Privacy'],
                    'title' => ['ar' => 'Mini Compound', 'en' => 'Mini Compound'],
                    'description' => ['ar' => 'عدد محدود من الوحدات بتخطيط معماري هادئ ومساحات خضراء مشتركة وأمن متكامل.', 'en' => 'A boutique cluster of residences with tranquil architecture and landscaped courtyards.'],
                    'file' => 'seed-demo/models/mini-compound.webp',
                    'sort_order' => 2,
                ],
                [
                    'badge' => ['ar' => 'مجتمع متكامل', 'en' => 'Integrated Community'],
                    'title' => ['ar' => 'Compound', 'en' => 'Gated Compound'],
                    'description' => ['ar' => 'لمن يبحث عن مجتمع سكني متكامل الخدمات واللاندسكيب بتكلفة بناء فعلية عادلة.', 'en' => 'For families seeking a full-service residential community built via shared ownership.'],
                    'file' => 'seed-demo/models/compound.webp',
                    'sort_order' => 3,
                ],
            ];

            foreach ($housingModels as $hm) {
                $imgPath = DemoVisualGenerator::ensureArchitecturalImage(
                    $hm['file'],
                    $hm['title']['en'],
                    $hm['badge']['en'],
                    [18, 65, 45],
                    [215, 236, 167],
                    1000,
                    640
                );
                HousingModel::query()->create([
                    'badge' => $hm['badge'],
                    'title' => $hm['title'],
                    'description' => $hm['description'],
                    'image_path' => $imgPath,
                    'webp_path' => $imgPath,
                    'is_active' => true,
                    'sort_order' => $hm['sort_order'],
                ]);
            }
        }

        // 3. Video Testimonials (5 Portrait 9:16 Video Cards for 3D Coverflow)
        $testimonials = [
            ['idx' => 1, 'client_name' => ['ar' => 'م. أحمد الشريف', 'en' => 'Eng. Ahmed El-Sherif'], 'client_subtitle' => ['ar' => 'مشارك في مشروع B2-31 — أكتوبر الجديدة', 'en' => 'Co-Owner in B2-31 — New October'], 'quote' => ['ar' => 'وفّرت أكتر من مليون ونص مقارنة بنفس المساحة عند المطورين، وكل فاتورة بشوفها بنفسي.', 'en' => 'Saved over 1.5M EGP compared to developers for the exact same area, with total invoice transparency.'], 'video_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ'],
            ['idx' => 2, 'client_name' => ['ar' => 'د. سارة منصور', 'en' => 'Dr. Sara Mansour'], 'client_subtitle' => ['ar' => 'مالكة وحدة — التوسعات الشمالية', 'en' => 'Homeowner — Northern Extensions'], 'quote' => ['ar' => 'الحساب البنكي الموحد والعقود الموثقة خلّتني مطمئنة من أول يوم لحد الاستلام.', 'en' => 'The unified project bank account and authenticated contracts gave me total peace of mind.'], 'video_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ'],
            ['idx' => 3, 'client_name' => ['ar' => 'أ. كريم عبد الرحمن', 'en' => 'Karim Abdelrahman'], 'client_subtitle' => ['ar' => 'مشارك في مشروع B7-54 — زايد الجديدة', 'en' => 'Co-Owner in B7-54 — New Zayed'], 'quote' => ['ar' => 'أول مرة أختار تقسيم شقتي بنفسي وأدفع بسعر التكلفة الحقيقي بدون سماسرة ولا هوامش.', 'en' => 'First time designing my layout directly and paying actual construction cost without middlemen.'], 'video_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ'],
            ['idx' => 4, 'client_name' => ['ar' => 'م. محمود الديب', 'en' => 'Eng. Mahmoud El-Deeb'], 'client_subtitle' => ['ar' => 'مشارك في اتحاد ملاك مِلك', 'en' => 'MELK Owners Union Member'], 'quote' => ['ar' => 'الشفافية في تقارير الإنجاز الشهرية ومراقب الحسابات فرقت جداً عن أي تجربة عقارية تانية.', 'en' => 'Monthly progress reports and independent auditing made all the difference.'], 'video_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ'],
            ['idx' => 5, 'client_name' => ['ar' => 'أ. ياسمين حسن', 'en' => 'Yasmine Hassan'], 'client_subtitle' => ['ar' => 'مجموعة البداية — القاهرة الجديدة', 'en' => 'Founding Group — New Cairo'], 'quote' => ['ar' => 'فكرة إننا جيران متقاربين في الاحتياج وبنبني بيتنا سوا خلت الحلم قريب وحقيقي.', 'en' => 'Building alongside like-minded neighbors turned owning a family home into a reachable reality.'], 'video_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ'],
        ];

        foreach ($testimonials as $t) {
            $thumb = DemoVisualGenerator::ensureArchitecturalImage(
                "seed-demo/testimonials/story-{$t['idx']}.webp",
                $t['client_name']['en'],
                'Real Co-Owner Video Story',
                [14 + $t['idx'] * 3, 52 + $t['idx'] * 4, 38 + $t['idx'] * 2],
                [215, 236, 167],
                540,
                960
            );
            $existing = VideoTestimonial::query()->where('sort_order', $t['idx'])->first();
            if ($existing) {
                $existing->update(['thumbnail_path' => $thumb, 'thumbnail_webp' => $thumb]);
            } else {
                VideoTestimonial::query()->create([
                    'client_name' => $t['client_name'],
                    'client_subtitle' => $t['client_subtitle'],
                    'quote' => $t['quote'],
                    'video_provider' => 'youtube',
                    'video_url' => $t['video_url'],
                    'thumbnail_path' => $thumb,
                    'thumbnail_webp' => $thumb,
                    'is_featured' => $t['idx'] <= 3,
                    'is_active' => true,
                    'sort_order' => $t['idx'],
                ]);
            }
        }

        // 4. FAQs (6 Core Bilingual FAQs)
        if (Faq::query()->count() === 0) {
            $faqs = [
                ['category' => ['ar' => 'عن النموذج', 'en' => 'About the Model'], 'question' => ['ar' => 'هل مِلك شركة تطوير عقاري تقليدية؟', 'en' => 'Is MELK a traditional real-estate developer?'], 'answer' => ['ar' => 'لا، مِلك نموذج قائم على المشاركة في صناعة وامتلاك المشروع (اتحاد ملاك منظم)، بحيث تذهب أموال المشاركين مباشرة إلى الأرض والبناء دون تحميل سعر الوحدة أرباح مطورين أو عمولات وسطاء ضخمة.', 'en' => 'No. MELK organizes cooperative home ownership (owners union), directing member funds directly into land and construction without inflated developer profit margins or brokerage layers.'], 'sort_order' => 1],
                ['category' => ['ar' => 'الضمانات المالية', 'en' => 'Financial Safeguards'], 'question' => ['ar' => 'هل يوجد حساب بنكي موحد للمشروع؟', 'en' => 'Is there a dedicated project bank account?'], 'answer' => ['ar' => 'نعم، يتم فصل التدفقات المالية لكل مشروع في حساب بنكي مخصص وموحد مع رقابة مالية ومستشار هندسي وقانوني، ويطّلع كل مشارك على المصروفات المعتمدة والموردين بوضوح كامل.', 'en' => 'Yes. Each project maintains a segregated unified bank account overseen by an independent auditor plus engineering and legal advisors, with transparent expense reporting to all members.'], 'sort_order' => 2],
                ['category' => ['ar' => 'التسجيل والالتزام', 'en' => 'Registration'], 'question' => ['ar' => 'هل تسجيل الاهتمام على الموقع يلزمني بدفع أي مبالغ؟', 'en' => 'Does registering interest require any payment or commitment?'], 'answer' => ['ar' => 'التسجيل مجاني تماماً ولا يترتب عليه أي التزام مالي أو تعاقدي. الهدف منه فهم احتياجاتك وميزانيتك ومشاركتك الفرص المناسبة قبل أي خطوة رسمية.', 'en' => 'Registration is 100% free with zero financial or legal obligation. It simply helps us match your area and budget preferences with upcoming projects.'], 'sort_order' => 3],
                ['category' => ['ar' => 'السداد والتكلفة', 'en' => 'Payments & Cost'], 'question' => ['ar' => 'كيف يتم سداد تكلفة الأرض والبناء؟', 'en' => 'How are land and construction payments structured?'], 'answer' => ['ar' => 'يشارك كل عضو بمقدم شراء الأرض وفق حصته الفعلية، ثم تُقسّط تكاليف الإنشاء على مراحل البناء (غالباً خلال 18 إلى 24 شهراً) بناءً على الجدول الهندسي الفعلي.', 'en' => 'Each member contributes their exact share of land acquisition upfront, followed by milestone-based construction installments typically spread over 18–24 months.'], 'sort_order' => 4],
                ['category' => ['ar' => 'الضمانات القانونية', 'en' => 'Legal Protection'], 'question' => ['ar' => 'كيف أضمن حقي القانوني في الأرض والوحدة؟', 'en' => 'How is my legal ownership protected?'], 'answer' => ['ar' => 'تُسجّل حصة كل مشارك في الأرض بعقود موثقة رسمياً وفق الهيكل القانوني المعتمد للمشروع، ويكون المالك شريكاً أصيلاً في ملكية الأرض والمبنى منذ اليوم الأول.', 'en' => 'Each co-owner holds an officially documented ownership share in the land and structure from day one under authenticated legal contracts.'], 'sort_order' => 5],
                ['category' => ['ar' => 'التنفيذ والجودة', 'en' => 'Quality & Delivery'], 'question' => ['ar' => 'هل خفض السعر يعني تقليل جودة التشطيب أو البناء؟', 'en' => 'Does lower cost mean lower construction quality?'], 'answer' => ['ar' => 'بالعكس تماماً؛ التوفير يأتي من إلغاء هوامش المطورين وحملات الإعلانات المليونية والسمسرة، بينما نلتزم بأعلى مواصفات الخرسانة والواجهات بإشراف استشاري هندسي مستقل.', 'en' => 'Not at all. Savings come purely from removing developer markups, massive ad budgets, and brokerage commissions — never from cutting structural or architectural quality.'], 'sort_order' => 6],
            ];
            foreach ($faqs as $faq) {
                Faq::query()->create(array_merge($faq, ['is_active' => true]));
            }
        }

        // 5. Blog Categories & 4 SEO Articles with Generated Covers
        $catUnion = BlogCategory::query()->firstOrCreate(['slug' => 'owners-union-guide'], ['name' => ['ar' => 'دليل اتحاد الملاك', 'en' => 'Owners Union Guide'], 'is_active' => true, 'sort_order' => 1]);
        $catFinance = BlogCategory::query()->firstOrCreate(['slug' => 'real-estate-finance'], ['name' => ['ar' => 'التمويل والتوفير العقاري', 'en' => 'Smart Real Estate Savings'], 'is_active' => true, 'sort_order' => 2]);
        $catLegal = BlogCategory::query()->firstOrCreate(['slug' => 'legal-safeguards'], ['name' => ['ar' => 'الضمانات القانونية', 'en' => 'Legal Safeguards'], 'is_active' => true, 'sort_order' => 3]);

        $posts = [
            ['slug' => 'how-owners-union-saves-up-to-55-percent', 'category_id' => $catUnion->id, 'title' => ['ar' => 'كيف يوفر نظام اتحاد الملاك حتى 55% من سعر شقتك؟', 'en' => 'How Cooperative Owners Unions Save Up to 55% on Your Home'], 'excerpt' => ['ar' => 'تحليل عملي لمكونات سعر الشقة في السوق التقليدي مقارنةً بالبناء التشاركي بسعر التكلفة الحقيقي.', 'en' => 'A transparent breakdown of traditional developer pricing versus cooperative build-at-cost ownership.'], 'content' => ['ar' => '<p>عندما تشتري شقة من مطور عقاري تقليدي، فأنت لا تدفع ثمن الأرض والطوب والخرسانة فقط؛ بل تتحمل أيضاً ميزانيات تسويق ضخمة، وعمولات شركات وساطة، ومصروفات إدارية، وهامش ربح مرتفع.</p><h3>أين يذهب الفرق؟</h3><p>في نموذج <strong>مِلك</strong>، تتشارك الأسر ذات الاحتياج المتقارب في شراء قطعة الأرض وتمويل البناء عبر حساب بنكي موحد وإشراف هندسي مستقل، مما يجعل كل جنيه يذهب مباشرة إلى جودة بيتك.</p>', 'en' => '<p>When buying from a traditional developer, your price covers far more than land and concrete: massive marketing campaigns, broker commissions, corporate overhead, and steep developer profit margins.</p><h3>Where Do the Savings Come From?</h3><p>With <strong>MELK</strong>, families with aligned housing needs acquire land together and fund construction through a unified project bank account with independent engineering supervision.</p>'], 'reading_time_minutes' => 4],
            ['slug' => 'legal-checklist-before-joining-union', 'category_id' => $catLegal->id, 'title' => ['ar' => '5 ضمانات قانونية يجب التأكد منها قبل الانضمام لأي اتحاد ملاك', 'en' => '5 Legal Safeguards to Verify Before Joining an Owners Union'], 'excerpt' => ['ar' => 'من توثيق حصة الأرض وحتى الحساب البنكي الموحد ومراقب الحسابات — دليلك الكامل للأمان القانوني.', 'en' => 'From land-share registration to unified banking and external auditing — your complete legal checklist.'], 'content' => ['ar' => '<p>نجاح أي مشروع تشاركي يبدأ من الإطار القانوني والمالي المنضبط. تأكد دائماً من وجود عقود موثقة تحفظ حصتك في الأرض، وحساب بنكي مستقل لكل مشروع، وتقارير صرف دورية معتمدة من مراقب حسابات واستشاري هندسي.</p>', 'en' => '<p>Every successful cooperative project starts with disciplined legal and financial governance: registered land share contracts, a project-dedicated bank account, and periodic audited disbursement reports.</p>'], 'reading_time_minutes' => 5],
            ['slug' => 'new-october-vs-new-zayed-cost-ownership', 'category_id' => $catFinance->id, 'title' => ['ar' => 'أكتوبر الجديدة أم الشيخ زايد الجديدة؟ كيف تختار موقع بيتك بسعر التكلفة', 'en' => 'New October vs. New Zayed: Choosing Your Best Build-at-Cost Location'], 'excerpt' => ['ar' => 'مقارنة سريعة بين الفرص المتاحة ومساحات الشقق والجدوى الاستثمارية للسكن العائلي.', 'en' => 'Comparing plot availability, family apartment layouts, and long-term value across West Cairo.'], 'content' => ['ar' => '<p>تتميز مدينتا أكتوبر الجديدة وتوسعات الشيخ زايد بتخطيط عمراني حديث وكثافة سكانية منخفضة، ما يجعلهما من أفضل الوجهات للأسر الباحثة عن سكن هادئ بقيمة استثمارية متنامية.</p>', 'en' => '<p>Both New October and New Sheikh Zayed offer modern urban planning and low-density neighborhoods, making them prime choices for families building at true cost.</p>'], 'reading_time_minutes' => 4],
            ['slug' => 'unified-project-bank-account-explained', 'category_id' => $catFinance->id, 'title' => ['ar' => 'كيف يعمل الحساب البنكي الموحد للمشروع ولماذا يحمي مدخراتك؟', 'en' => 'How a Unified Project Bank Account Protects Your Home Savings'], 'excerpt' => ['ar' => 'شرح مبسّط لآلية الصرف على المستخلصات الهندسية ومراجعة مراقب الحسابات في مشاريع مِلك.', 'en' => 'A clear overview of milestone-based disbursement and independent auditing in MELK projects.'], 'content' => ['ar' => '<p>في مشاريع مِلك لا تُخلط أموال مشروع بآخر أبداً؛ لكل عمارة حساب بنكي مستقل لا يُصرف منه إلا بمستخلص هندسي معتمد من الاستشاري ومراجعة مالية شفافة يطّلع عليها جميع الملاك.</p>', 'en' => '<p>MELK never commingles funds across buildings. Every project operates through a dedicated bank account where disbursements require verified engineering sign-off.</p>'], 'reading_time_minutes' => 3],
        ];

        foreach ($posts as $idx => $post) {
            $img = DemoVisualGenerator::ensureArchitecturalImage(
                "seed-demo/blog/{$post['slug']}.webp",
                'MELK INSIGHTS #'.($idx + 1),
                $post['title']['en'],
                [18 + $idx * 4, 64, 46],
                [215, 236, 167]
            );
            BlogPost::query()->updateOrCreate(
                ['slug' => $post['slug']],
                array_merge($post, [
                    'author_id' => $admin?->id,
                    'featured_image' => $img,
                    'featured_webp' => $img,
                    'status' => BlogPostStatus::Published,
                    'published_at' => now()->subDays(6 - $idx),
                ])
            );
        }

        // 6. Realistic Sample Leads (6 Across Pipeline Stages)
        if (Lead::query()->count() === 0) {
            $sampleLeads = [
                ['full_name' => 'طارق إبراهيم', 'phone' => '01012345678', 'phone_normalized' => '201012345678', 'preferred_city' => 'أكتوبر الجديدة', 'budget_tier' => '2-3 مليون', 'calculator_budget_egp' => 3000000, 'calculator_estimated_saving_egp' => 1650000, 'property_type' => PropertyType::Apartment, 'target_timeline' => TargetTimeline::Soon, 'source_page' => 'hero', 'utm_source' => 'facebook', 'utm_campaign' => 'melk_launch_q1', 'status' => LeadStatus::New, 'priority' => LeadPriority::Hot, 'project_id' => $seededProjects[0]->id ?? null, 'assigned_to' => $agent?->id ?? $admin?->id],
                ['full_name' => 'نورهان خالد', 'phone' => '01123456789', 'phone_normalized' => '201123456789', 'preferred_city' => 'الشيخ زايد الجديدة', 'budget_tier' => 'أكثر من 3 مليون', 'calculator_budget_egp' => 5000000, 'calculator_estimated_saving_egp' => 2750000, 'property_type' => PropertyType::Villa, 'target_timeline' => TargetTimeline::WithinYear, 'source_page' => 'landing_form', 'utm_source' => 'instagram', 'utm_campaign' => 'zayed_union', 'status' => LeadStatus::Qualified, 'priority' => LeadPriority::Hot, 'project_id' => $seededProjects[1]->id ?? null, 'assigned_to' => $admin?->id],
                ['full_name' => 'محمد السعيد', 'phone' => '01234567890', 'phone_normalized' => '201234567890', 'preferred_city' => 'التجمع الخامس', 'budget_tier' => '1.5-2 مليون', 'calculator_budget_egp' => 2000000, 'calculator_estimated_saving_egp' => 1100000, 'property_type' => PropertyType::Apartment, 'target_timeline' => TargetTimeline::Soon, 'source_page' => 'project_page', 'utm_source' => 'google', 'utm_campaign' => 'cost_apartment', 'status' => LeadStatus::MeetingScheduled, 'priority' => LeadPriority::Hot, 'project_id' => $seededProjects[2]->id ?? null, 'assigned_to' => $agent?->id ?? $admin?->id],
                ['full_name' => 'عمر حسام الدين', 'phone' => '01555667788', 'phone_normalized' => '201555667788', 'preferred_city' => 'أكتوبر الجديدة', 'budget_tier' => '1-1.5 مليون', 'calculator_budget_egp' => 1500000, 'calculator_estimated_saving_egp' => 825000, 'property_type' => PropertyType::Apartment, 'target_timeline' => TargetTimeline::TwoThreeYears, 'source_page' => 'landing_form', 'utm_source' => 'facebook', 'utm_campaign' => 'melk_launch_q1', 'status' => LeadStatus::Contacted, 'priority' => LeadPriority::Warm, 'project_id' => $seededProjects[0]->id ?? null, 'assigned_to' => $admin?->id],
                ['full_name' => 'هبة الله محمود', 'phone' => '01099887766', 'phone_normalized' => '201099887766', 'preferred_city' => 'الشيخ زايد', 'budget_tier' => '2-3 مليون', 'calculator_budget_egp' => 3500000, 'calculator_estimated_saving_egp' => 1925000, 'property_type' => PropertyType::Apartment, 'target_timeline' => TargetTimeline::Soon, 'source_page' => 'popup', 'utm_source' => 'organic', 'utm_campaign' => null, 'status' => LeadStatus::JoinedUnion, 'priority' => LeadPriority::Hot, 'project_id' => $seededProjects[1]->id ?? null, 'assigned_to' => $admin?->id],
                ['full_name' => 'رامي شريف', 'phone' => '01033445566', 'phone_normalized' => '201033445566', 'preferred_city' => 'القاهرة الجديدة', 'budget_tier' => '2-3 مليون', 'calculator_budget_egp' => 4200000, 'calculator_estimated_saving_egp' => 2310000, 'property_type' => PropertyType::Apartment, 'target_timeline' => TargetTimeline::WithinYear, 'source_page' => 'calculator', 'utm_source' => 'youtube', 'utm_campaign' => 'video_concept', 'status' => LeadStatus::New, 'priority' => LeadPriority::Warm, 'project_id' => $seededProjects[2]->id ?? null, 'assigned_to' => $agent?->id ?? $admin?->id],
            ];

            foreach ($sampleLeads as $sl) {
                $lead = Lead::query()->create(array_merge($sl, ['locale' => 'ar']));
                LeadActivity::query()->create([
                    'lead_id' => $lead->id,
                    'user_id' => $sl['assigned_to'],
                    'type' => 'created',
                    'body' => 'تم تسجيل الاهتمام بنجاح ضمن بيانات العرض الأولي.',
                ]);
            }
        }
    }
}
