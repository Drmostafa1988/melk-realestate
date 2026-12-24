<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

final class SettingsService
{
    private const CACHE_KEY = 'melk.site_settings.all';
    private const CACHE_TTL_SECONDS = 3600;

    /** @var array<string, mixed>|null */
    private ?array $memoized = null;

    /** @return array<string, mixed> */
    public function all(): array
    {
        if ($this->memoized !== null) {
            return $this->memoized;
        }

        if (! Schema::hasTable('site_settings')) {
            return $this->defaults();
        }

        /** @var array<string, mixed> $stored */
        $stored = Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, static function (): array {
            return SiteSetting::query()
                ->get(['key', 'value'])
                ->mapWithKeys(static fn (SiteSetting $s): array => [$s->key => $s->value])
                ->all();
        });

        $defaults = $this->defaults();
        $merged = array_replace_recursive($defaults, $stored);

        // Preserve exact admin-defined list arrays (avoid array_replace_recursive resurrecting deleted default brackets)
        if (isset($stored['calculator']['brackets']) && is_array($stored['calculator']['brackets'])) {
            $merged['calculator']['brackets'] = array_values($stored['calculator']['brackets']);
        }

        $this->memoized = $merged;

        return $merged;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return data_get($this->all(), $key, $default);
    }

    /** @param array<string, mixed> $value */
    public function put(string $group, string $key, array $value): void
    {
        SiteSetting::query()->updateOrCreate(
            ['key' => $key],
            ['group' => $group, 'value' => $value]
        );

        $this->flush();
    }

    public function flush(): void
    {
        $this->memoized = null;
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, mixed> */
    public function defaults(): array
    {
        return [
            'branding' => [
                'site_name' => [
                    'ar' => 'مِلك — التملك العقاري بسعر التكلفة',
                    'en' => 'MELK — Co-Ownership Real Estate at Cost',
                ],
                'tagline' => [
                    'ar' => 'نشارك. نبني. نملك.',
                    'en' => 'Share. Build. Own.',
                ],
                'logo_path' => null,
                'logo_light_path' => null,
            ],
            'contact' => [
                'phone_primary' => '01000000000',
                'phone_secondary' => '',
                'whatsapp_number' => '201000000000',
                'email' => 'info@melkrealestate.eg',
                'address' => [
                    'ar' => 'الشيخ زايد — أكتوبر الجديدة، الجيزة، مصر',
                    'en' => 'Sheikh Zayed — New October, Giza, Egypt',
                ],
                'working_hours' => [
                    'ar' => 'السبت إلى الخميس: 10 صباحاً – 7 مساءً',
                    'en' => 'Saturday – Thursday: 10:00 AM – 7:00 PM',
                ],
                'map_embed_url' => '',
                'map_link_url' => '',
            ],
            'social' => [
                'facebook' => '',
                'instagram' => '',
                'youtube' => '',
                'tiktok' => '',
                'linkedin' => '',
            ],
            'calculator' => [
                'mode' => 'fixed_percentage', // fixed_percentage | tiered_brackets
                'min_budget_egp' => 1500000,
                'max_budget_egp' => 9000000,
                'step_egp' => 100000,
                'default_budget_egp' => 3000000,
                'fixed_saving_percent' => 55.0,
                'brackets' => [
                    [
                        'min_egp' => 1500000,
                        'max_egp' => 3000000,
                        'saving_percent' => 45.0,
                        'label_ar' => 'شريحة الوحدات الاقتصادية والمتوسطة',
                        'label_en' => 'Smart & Mid-Tier Residential Bracket',
                    ],
                    [
                        'min_egp' => 3000001,
                        'max_egp' => 6000000,
                        'saving_percent' => 55.0,
                        'label_ar' => 'شريحة الشقق العائلية المميزة',
                        'label_en' => 'Family & Prime Residences Bracket',
                    ],
                    [
                        'min_egp' => 6000001,
                        'max_egp' => 9000000,
                        'saving_percent' => 65.0,
                        'label_ar' => 'شريحة الدوبلكس والميني كمبوند',
                        'label_en' => 'Duplex & Mini-Compound Bracket',
                    ],
                ],
                'disclaimer' => [
                    'ar' => 'الأرقام أعلاه مثال توضيحي لفكرة النموذج وليست سعراً نهائياً أو وعداً بتوفير محدد. السعر الفعلي يعتمد على الأرض، التصميم، المواصفات، التكاليف والتنفيذ.',
                    'en' => 'Figures shown are illustrative estimates and not a binding price offer. Actual cost depends on land acquisition, architectural specs, and construction costs.',
                ],
            ],
            'landing' => [
                'hero_eyebrow' => [
                    'ar' => 'البيت يبدأ بنا. لا بسعر السوق.',
                    'en' => 'Your home starts with us — not developer markups.',
                ],
                'hero_title' => [
                    'ar' => 'ماذا لو كان البيت الذي تحلم به... لا يجب أن يكلفك ثروة؟',
                    'en' => 'What if the home you dream of... didn\'t have to cost a fortune?',
                ],
                'hero_description' => [
                    'ar' => 'مِلك مشروع عقاري قائم على المشاركة في صناعة وامتلاك المشروع، بهدف الوصول إلى منزل مناسب بسعر أكثر عدلاً، بدلاً من تحميل سعر الوحدة هوامش وتكاليف التسويق والبيع والتطوير التقليدي.',
                    'en' => 'MELK is a cooperative real-estate ownership model where families pool together to acquire land and build at true cost — eliminating inflated developer markups, marketing overhead, and broker commissions.',
                ],
                'concept_video_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
                'concept_video_title' => [
                    'ar' => 'ماذا لو كان البيت الذي تحلم به... لا يحتاج أن تدفع ثمن اسم المطور؟',
                    'en' => 'What if your dream home... didn\'t charge you for a developer\'s brand name?',
                ],
                'concept_video_subtitle' => [
                    'ar' => 'شاهد كيف نجمع الأسر ونبني معاً بسعر التكلفة الحقيقي وبضمانات قانونية ومالية كاملة.',
                    'en' => 'Watch how we unite families to build together at genuine cost price with full legal and banking governance.',
                ],
                'show_housing_models' => true,
                'show_first_100' => true,
                'show_testimonials' => true,
                'show_blog_preview' => true,
            ],
            'tracking' => [
                'ga4_measurement_id' => '',
                'meta_pixel_id' => '',
                'gtm_container_id' => '',
                'tiktok_pixel_id' => '',
                'cookie_consent_enabled' => true,
                'turnstile_site_key' => '',
                'turnstile_secret_key' => '',
            ],
            'seo' => [
                'default_title' => [
                    'ar' => 'مِلك | امتلك وحدتك العقارية بسعر التكلفة — اتحاد ملاك',
                    'en' => 'MELK | Own Your Home at True Cost — Cooperative Real Estate',
                ],
                'default_description' => [
                    'ar' => 'مشروع مِلك للتملك العقاري التشاركي (اتحاد الملاك) — وفر حتى 55% من سعر السوق وامتلك شقتك بسعر التكلفة الحقيقي بأمان قانوني وحساب بنكي موحد للمشروع.',
                    'en' => 'MELK cooperative real-estate ownership platform. Save significantly compared to traditional developers and build your home at true cost with full legal transparency.',
                ],
                'default_keywords' => [
                    'ar' => 'ملك، اتحاد ملاك، شقق بسعر التكلفة، التملك العقاري التشاركي، شقق أكتوبر، الشيخ زايد، التجمع الخامس',
                    'en' => 'MELK, cooperative real estate Egypt, apartments at cost price, owners union, New October, Sheikh Zayed',
                ],
                'meta_author' => [
                    'ar' => 'مِلك للتطوير والتملك العقاري التشاركي',
                    'en' => 'MELK Real Estate Co-Ownership',
                ],
                'og_type' => 'website',
                'og_title' => [
                    'ar' => 'مِلك — نشارك. نبني. نملك.',
                    'en' => 'MELK — Share. Build. Own.',
                ],
                'og_description' => [
                    'ar' => 'امتلك وحدتك السكنية بسعر التكلفة الحقيقي عبر نظام اتحاد الملاك المنظم بشفافية مالية وهندسية كاملة.',
                    'en' => 'Own your home at true construction cost through MELK organized cooperative real estate.',
                ],
                'default_og_image' => null,
                'twitter_handle' => '',
                'robots_index' => true,
                'robots_follow' => true,
                'google_site_verification' => '',
                'bing_site_verification' => '',
                'sitemap_enabled' => true,
                'custom_sitemap_xml' => '',
                'custom_robots_txt' => '',
                'global_custom_json_ld' => '',
                'pages' => [
                    'home' => [
                        'meta_title' => ['ar' => 'مِلك | امتلك شقتك بسعر التكلفة — نظام اتحاد الملاك المنظم', 'en' => 'MELK | Own Your Home at True Cost — Organized Owners Union'],
                        'meta_description' => ['ar' => 'نشارك. نبني. نملك. امتلك منزلك بسعر التكلفة الحقيقي ووفّر هوامش المطورين مع ضمانات قانونية وحساب بنكي مشترك.', 'en' => 'Share. Build. Own. Own your apartment at genuine cost price without developer markups, with full legal and financial transparency.'],
                        'meta_keywords' => ['ar' => 'شقة بسعر التكلفة، اتحاد ملاك، ملك عقارات، مشاريع أكتوبر، الشيخ زايد', 'en' => 'apartment at cost Egypt, cooperative housing, MELK real estate'],
                        'robots_index' => true,
                        'robots_follow' => true,
                    ],
                    'projects' => [
                        'meta_title' => ['ar' => 'مشاريع مِلك الحالية والسابقة | التملك بسعر التكلفة', 'en' => 'Current & Completed Projects | MELK Real Estate'],
                        'meta_description' => ['ar' => 'تصفح مشاريع مِلك الجارية والمكتملة في أكتوبر والشيخ زايد والقاهرة الجديدة، نسب الإنجاز، المخططات، والوحدات المتاحة.', 'en' => 'Explore MELK current and completed cooperative real-estate projects with progress updates, floor plans, and unit availability.'],
                        'meta_keywords' => ['ar' => 'مشاريع ملك، مشاريع اتحاد ملاك، عمارات أكتوبر، مشاريع سكنية بسعر التكلفة', 'en' => 'MELK projects, Egypt build at cost projects, cooperative apartments'],
                        'robots_index' => true,
                        'robots_follow' => true,
                    ],
                    'blog' => [
                        'meta_title' => ['ar' => 'مدونة مِلك | دليل التملك بسعر التكلفة واتحاد الملاك', 'en' => 'MELK Blog | Guide to Cost-Price Co-Ownership'],
                        'meta_description' => ['ar' => 'مقالات وأدلة عملية حول نظام اتحاد الملاك، الضمانات القانونية، حاسبة التوفير العقاري، وكيف تحصل على شقتك بسعر التكلفة.', 'en' => 'Guides and articles on cooperative real-estate ownership, legal governance, and saving on your next home in Egypt.'],
                        'meta_keywords' => ['ar' => 'مدونة ملك، مقالات عقارية، شرح اتحاد الملاك، نصائح شراء شقة', 'en' => 'MELK blog, real estate guide Egypt, owners union explained'],
                        'robots_index' => true,
                        'robots_follow' => true,
                    ],
                    'contact' => [
                        'meta_title' => ['ar' => 'تواصل مع فريق مِلك | استشارة عقارية مجانية', 'en' => 'Contact MELK Team | Free Real Estate Consultation'],
                        'meta_description' => ['ar' => 'تواصل مع فريق مِلك لحجز جلسة توضيحية حول المشاريع المتاحة، الشروط القانونية، وكيفية الانضمام لأقرب مجموعة.', 'en' => 'Contact the MELK advisory team for a free consultation on current projects, legal terms, and joining our next co-ownership group.'],
                        'meta_keywords' => ['ar' => 'تواصل مع ملك، رقم ملك عقارات، حجز استشارة اتحاد ملاك', 'en' => 'contact MELK, MELK phone, Egypt real estate consultation'],
                        'robots_index' => true,
                        'robots_follow' => true,
                    ],
                ],
            ],
        ];
    }
}
