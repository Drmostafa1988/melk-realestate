<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Master Dynamic Content Engine for EVERY section & inner page of Melk (100% Arabic + English),
 * backed by strict UI-protective character limits so editors can never break layout geometry.
 */
final class PageContentService
{
    private const CACHE_KEY = 'melk.page_content.all';
    private const CACHE_TTL = 3600;

    /** @var array<string, mixed>|null */
    private ?array $memoized = null;

    /** @return array<string, mixed> */
    public function all(): array
    {
        if ($this->memoized !== null) {
            return $this->memoized;
        }

        $defaults = $this->defaults();

        if (! Schema::hasTable('site_settings')) {
            return $defaults;
        }

        /** @var array<string, mixed> $stored */
        $stored = Cache::remember(self::CACHE_KEY, self::CACHE_TTL, static function (): array {
            $row = SiteSetting::query()->where('key', 'page_content')->first();

            return is_array($row?->value) ? $row->value : [];
        });

        $merged = array_replace_recursive($defaults, $stored);

        // Preserve exact sequential arrays if stored (avoid array_replace_recursive ghost items)
        foreach (['problem.tiles', 'flow.steps', 'comparison.rows', 'pillars.items', 'how.steps', 'first100.perks', 'governance.guarantees', 'governance.nodes', 'governance.timeline', 'transparency.pillars'] as $listPath) {
            $storedList = data_get($stored, $listPath);
            if (is_array($storedList) && $storedList !== []) {
                data_set($merged, $listPath, array_values($storedList));
            }
        }

        // Backfill first100 perk accordion descriptions if previously saved without desc_ar/desc_en
        if (isset($merged['first100']['perks']) && is_array($merged['first100']['perks'])) {
            $defaultPerks = $defaults['first100']['perks'] ?? [];
            foreach ($merged['first100']['perks'] as $i => $perk) {
                if (is_array($perk)) {
                    if (empty($perk['desc_ar']) && ! empty($defaultPerks[$i]['desc_ar'])) {
                        $merged['first100']['perks'][$i]['desc_ar'] = $defaultPerks[$i]['desc_ar'];
                    }
                    if (empty($perk['desc_en']) && ! empty($defaultPerks[$i]['desc_en'])) {
                        $merged['first100']['perks'][$i]['desc_en'] = $defaultPerks[$i]['desc_en'];
                    }
                }
            }
        }

        $this->memoized = $merged;

        return $merged;
    }

    public function text(string $dotKey, ?string $locale = null, string $fallback = ''): string
    {
        $locale ??= app()->getLocale();
        $val = data_get($this->all(), "{$dotKey}.{$locale}");
        if (is_string($val) && trim($val) !== '') {
            return $val;
        }
        $arVal = data_get($this->all(), "{$dotKey}.ar");

        return is_string($arVal) && trim($arVal) !== '' ? $arVal : $fallback;
    }

    /** @return array<int, array<string, mixed>> */
    public function list(string $dotKey): array
    {
        $val = data_get($this->all(), $dotKey, []);

        return is_array($val) ? array_values($val) : [];
    }

    /** @param array<string, mixed> $partial */
    public function mergeAndSave(array $partial): void
    {
        $existing = [];
        if (Schema::hasTable('site_settings')) {
            $row = SiteSetting::query()->where('key', 'page_content')->first();
            $existing = is_array($row?->value) ? $row->value : [];
        }

        $next = array_replace_recursive($existing, $partial);

        // Exact replacement for sequential list arrays sent in $partial
        foreach (['problem.tiles', 'flow.steps', 'comparison.rows', 'pillars.items', 'how.steps', 'first100.perks', 'governance.guarantees', 'governance.nodes', 'governance.timeline', 'transparency.pillars'] as $listPath) {
            $incoming = data_get($partial, $listPath);
            if (is_array($incoming)) {
                data_set($next, $listPath, array_values($incoming));
            }
        }

        SiteSetting::query()->updateOrCreate(
            ['key' => 'page_content'],
            ['group' => 'cms', 'value' => $next]
        );

        $this->flush();
    }

    public function flush(): void
    {
        $this->memoized = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Authoritative Smart UI Character Limits (shared between Controller Validation & Live Admin Counters).
     *
     * @return array<string, array{ar: int, en: int}>
     */
    public function limits(): array
    {
        return [
            'eyebrow' => ['ar' => 55, 'en' => 65],
            'hero_title' => ['ar' => 70, 'en' => 80],
            'title' => ['ar' => 85, 'en' => 95],
            'subtitle' => ['ar' => 220, 'en' => 240],
            'description' => ['ar' => 220, 'en' => 240],
            'button' => ['ar' => 36, 'en' => 42],
            'badge' => ['ar' => 40, 'en' => 45],
            'short_item' => ['ar' => 65, 'en' => 75],
            'step_title' => ['ar' => 65, 'en' => 75],
            'step_desc' => ['ar' => 140, 'en' => 160],
            'closing' => ['ar' => 110, 'en' => 125],
        ];
    }

    /** @return array<string, mixed> */
    public function defaults(): array
    {
        return [
            'hero' => [
                'eyebrow' => ['ar' => 'البيت يبدأ بنا. لا بسعر السوق.', 'en' => 'Your home starts with us — not developer markups.'],
                'title' => ['ar' => 'ماذا لو كان البيت الذي تحلم به... لا يجب أن يكلفك ثروة؟', 'en' => 'What if the home you dream of... didn\'t have to cost a fortune?'],
                'description' => ['ar' => 'مِلك مشروع عقاري قائم على المشاركة في صناعة وامتلاك المشروع، بهدف الوصول إلى منزل مناسب بسعر أكثر عدلاً، بدلاً من تحميل سعر الوحدة هوامش وتكاليف التسويق والتطوير التقليدي.', 'en' => 'MELK is a cooperative real-estate ownership model uniting families to build at genuine cost — eliminating developer markups and brokerage overhead.'],
                'cta_primary' => ['ar' => 'سجّل اهتمامك في مِلك', 'en' => 'Register Your Interest'],
                'cta_secondary' => ['ar' => 'اعرف مِلك بيشتغل إزاي؟', 'en' => 'How does MELK work?'],
                'card_badge' => ['ar' => 'نظام اتحاد الملاك المنظم', 'en' => 'Organized Owners Union'],
                'card_trad_label' => ['ar' => 'السعر التقليدي', 'en' => 'Traditional Price'],
                'card_trad_sub' => ['ar' => 'تبدأ من وحدة للبيع', 'en' => 'Developer markup'],
                'card_melk_sub' => ['ar' => 'نبدأ من احتياجك', 'en' => 'True build cost'],
                'quick_form_title' => ['ar' => 'سجّل رقمك الآن وتواصل مع فريق مِلك مباشرة', 'en' => 'Leave your number for an instant callback'],
                'quick_form_badge' => ['ar' => 'تسجيل مجاني', 'en' => 'Free'],
                'quick_form_button' => ['ar' => 'احجز فرصتك الآن', 'en' => 'Reserve Your Spot'],
                'image_path' => 'seed-demo/hero/hero-residence.webp',
            ],
            'video' => [
                'eyebrow' => ['ar' => 'فكرة تستحق أن نتوقف عندها', 'en' => 'An Idea Worth Pausing For'],
                'title' => ['ar' => 'ماذا لو كان البيت الذي تحلم به... لا يحتاج أن تدفع ثمن اسم المطور؟', 'en' => 'What if your dream home... didn\'t charge for a developer\'s brand?'],
                'subtitle' => ['ar' => 'شاهد كيف نجمع الأسر ونبني معاً بسعر التكلفة الحقيقي وبضمانات قانونية ومالية كاملة.', 'en' => 'Watch how we unite families to build together at genuine cost with full legal governance.'],
                'button_label' => ['ar' => 'شاهد الفيديو التعريفي', 'en' => 'Watch Overview Video'],
            ],
            'problem' => [
                'eyebrow' => ['ar' => '٠٢ / نبدأ بالسؤال الصحيح', 'en' => '02 / Starting With the Right Question'],
                'title' => ['ar' => 'المشكلة مش في البيت... المشكلة في السعر', 'en' => 'The Problem Isn\'t the Home... It\'s the Price'],
                'description' => ['ar' => 'سعر الوحدة في السوق التقليدي لا يعكس الأرض والبناء فقط، بل تدخل فيه عناصر وتكاليف متعددة تتحملها الأسرة في النهاية.', 'en' => 'Traditional apartment pricing reflects far more than land and concrete — families end up paying layers of overhead and profit markups.'],
                'price_display' => ['ar' => '3,000,000 جنيه', 'en' => '3,000,000 EGP'],
                'price_note' => ['ar' => 'سعر وحدة افتراضي للتوضيح فقط', 'en' => 'Illustrative market unit price'],
                'closing' => ['ar' => 'في النهاية... أنت تدفع ثمن كل شيء.', 'en' => 'In the end... you pay for every single layer.'],
                'grid_caption' => ['ar' => 'سعر واحد... وراءه تكاليف كثيرة', 'en' => 'One Price Tag... Nine Layers Behind It'],
                'tiles' => [
                    ['ar' => 'البناء', 'en' => 'Construction'],
                    ['ar' => 'الإدارة', 'en' => 'Management'],
                    ['ar' => 'التسويق', 'en' => 'Marketing'],
                    ['ar' => 'المبيعات', 'en' => 'Sales Ops'],
                    ['ar' => 'عمولات', 'en' => 'Commissions'],
                    ['ar' => 'مصروفات تشغيلية', 'en' => 'Operating Costs'],
                    ['ar' => 'تكلفة الأرض', 'en' => 'Land Cost'],
                    ['ar' => 'هامش المطور', 'en' => 'Developer Margin'],
                    ['ar' => 'هامش المخاطر', 'en' => 'Risk Premium'],
                ],
            ],
            'flow' => [
                'eyebrow' => ['ar' => '٠٣ / فكرة تبدأ مننا', 'en' => '03 / An Idea Starting With Us'],
                'title' => ['ar' => 'ماذا لو غيّرنا طريقة امتلاك العقار؟', 'en' => 'What If We Reimagined Home Ownership?'],
                'description' => ['ar' => 'ماذا لو لم تبدأ من «وحدة للبيع»؟ نجمع الطلب الحقيقي، نفهم احتياجات الأسر، نحدد القدرة الشرائية، ثم نبحث عن الأرض والحل الهندسي الأنسب.', 'en' => 'What if we started from real families instead of units for sale? We align demand, secure the right plot, and build transparently.'],
                'closing' => ['ar' => 'من بيع العقار... إلى صناعة فرصة امتلاك.', 'en' => 'From selling property... to creating genuine ownership.'],
                'steps' => [
                    ['ar' => 'أسر', 'en' => 'Families'],
                    ['ar' => 'احتياج', 'en' => 'Need'],
                    ['ar' => 'مشاركة', 'en' => 'Pool'],
                    ['ar' => 'تخطيط', 'en' => 'Plan'],
                    ['ar' => 'أرض', 'en' => 'Land'],
                    ['ar' => 'بناء', 'en' => 'Build'],
                    ['ar' => 'امتلاك', 'en' => 'Own'],
                ],
            ],
            'comparison' => [
                'eyebrow' => ['ar' => '٠٤ / الفرق الحقيقي', 'en' => '04 / The Real Difference'],
                'title' => ['ar' => 'مِلك مش مطور عقاري تقليدي', 'en' => 'MELK Is Not a Traditional Developer'],
                'subtitle' => ['ar' => 'المقارنة هنا بين طريقتين لتنظيم المشروع؛ في مِلك نعيد ترتيب البداية حول احتياجات المشاركين.', 'en' => 'A clear look at two ways of organizing housing — MELK puts co-owners at the center from day one.'],
                'melk_badge' => ['ar' => 'بسعر التكلفة', 'en' => 'At True Cost'],
                'trad_title' => ['ar' => 'النموذج التقليدي', 'en' => 'Traditional Model'],
                'trad_badge' => ['ar' => 'سعر السوق', 'en' => 'Market Retail'],
                'rows' => [
                    ['melk_ar' => 'الاحتياج يبدأ أولاً', 'melk_en' => 'Family needs come first', 'trad_ar' => 'المنتج موجود أولاً', 'trad_en' => 'Pre-packaged unit comes first'],
                    ['melk_ar' => 'المشاركون يحددون الاحتياج', 'melk_en' => 'Members shape the project specs', 'trad_ar' => 'المطور يحدد المنتج', 'trad_en' => 'Developer dictates specs'],
                    ['melk_ar' => 'نموذج يركز على خفض التكلفة', 'melk_en' => 'Engineered to minimize true cost', 'trad_ar' => 'سعر يشمل هامش التطوير', 'trad_en' => 'Price includes steep profit margins'],
                    ['melk_ar' => 'مشاركة وتخطيط شفاف', 'melk_en' => 'Transparent joint planning', 'trad_ar' => 'تسويق وبيع وعمولات', 'trad_en' => 'Heavy marketing & broker commissions'],
                    ['melk_ar' => 'المشاركون يساهمون في صناعة المشروع', 'melk_en' => 'Members co-create their building', 'trad_ar' => 'العميل يشتري فقط', 'trad_en' => 'Buyer is just an end consumer'],
                    ['melk_ar' => 'استهداف تكلفة أكثر عدلاً', 'melk_en' => 'Fairer, verifiable build cost', 'trad_ar' => 'سعر السوق المرتفع', 'trad_en' => 'Inflated retail market price'],
                ],
            ],
            'calculator_copy' => [
                'eyebrow' => ['ar' => '٠٥ / مثال تفاعلي لفهم الإمكانية', 'en' => '05 / Interactive Savings Calculator'],
                'title' => ['ar' => 'المعادلة التي تستحق أن تراها', 'en' => 'The Equation Worth Seeing'],
                'subtitle' => ['ar' => 'حرّك المؤشر لاختيار سعر الوحدة في السوق التقليدي وشاهد التوفير المتوقع مع مِلك فوراً.', 'en' => 'Move the slider to your target market budget and see your estimated MELK cost and direct savings live.'],
                'slider_title' => ['ar' => 'جرّب حاسبة التوفير لميزانيتك:', 'en' => 'Try the Budget Savings Slider:'],
                'slider_subtitle' => ['ar' => 'حرّك المؤشر لمعرفة مقدار المال الذي ستحتفظ به بدلاً من منحه للمطورين', 'en' => 'Slide to discover how much capital you keep instead of paying developer margins'],
                'cta_button' => ['ar' => 'سجّل بهذه الميزانية الآن', 'en' => 'Register With This Budget'],
            ],
            'pillars' => [
                'eyebrow' => ['ar' => '٠٦ / الخفض يبدأ من طريقة العمل', 'en' => '06 / Savings Start With How We Build'],
                'title' => ['ar' => 'فلوسك تروح للبيت... مش للوسطاء', 'en' => 'Your Money Builds Your Home — Not Middlemen'],
                'subtitle' => ['ar' => 'ثمانية مسارات يستهدفها النموذج لخفض التكلفة دون اختزال قيمة البيت أو جودة التنفيذ.', 'en' => 'Eight structural levers that strip away non-value costs while preserving architectural quality.'],
                'closing' => ['ar' => 'كل جنيه نوفره... يزيد القيمة التي تحصل عليها الأسرة.', 'en' => 'Every pound saved directly increases the value your family receives.'],
                'items' => [
                    ['ar' => 'تقليل تكلفة التسويق', 'en' => 'Eliminate Heavy Marketing Spend'],
                    ['ar' => 'تقليل عمولات البيع', 'en' => 'Remove Broker Commissions'],
                    ['ar' => 'تقليل طبقات الوساطة', 'en' => 'Cut Out Middlemen Layers'],
                    ['ar' => 'الشراء والتعاقد بصورة منظمة', 'en' => 'Organized Group Procurement'],
                    ['ar' => 'تجميع الطلب الحقيقي', 'en' => 'Pool Verified Family Demand'],
                    ['ar' => 'اختيار نموذج البناء المناسب', 'en' => 'Optimal Architectural Model'],
                    ['ar' => 'الاستفادة من حجم المشروع', 'en' => 'Economies of Scale'],
                    ['ar' => 'إدارة التكلفة من البداية', 'en' => 'Cost Engineering From Day 1'],
                ],
            ],
            'how' => [
                'eyebrow' => ['ar' => '٠٧ / الطريق، خطوة بخطوة', 'en' => '07 / Step-by-Step Roadmap'],
                'title' => ['ar' => 'مِلك بيشتغل إزاي؟', 'en' => 'How Does MELK Work?'],
                'subtitle' => ['ar' => 'ثماني خطوات واضحة ومنظمة تنقلك من تسجيل الاهتمام المجاني وحتى استلام مفتاح بيتك بسعر التكلفة.', 'en' => 'Eight structured stages taking you from free registration to receiving the keys to your home at true cost.'],
                'steps' => [
                    ['ar_t' => 'سجّل اهتمامك', 'ar_d' => 'بداية مجانية للتعرف على الأسر المهتمة ومناطق البحث.', 'en_t' => 'Register Your Interest', 'en_d' => 'A free first step to understand your family housing needs.'],
                    ['ar_t' => 'نحدد احتياجاتك وقدرتك الشرائية', 'ar_d' => 'نفهم المساحة والموقع المناسب وما يمكنك تخصيصه شهرياً.', 'en_t' => 'Define Needs & Budget', 'en_d' => 'We map your preferred area, layout, and comfortable budget.'],
                    ['ar_t' => 'نجمع الأسر ذات الاحتياجات المتقاربة', 'ar_d' => 'طلب حقيقي يجمعه هدف مشترك لبناء سكن متجانس.', 'en_t' => 'Align Matching Families', 'en_d' => 'Real buyers with shared goals form a cohesive owners group.'],
                    ['ar_t' => 'نبحث عن أفضل فرصة أرض وموقع', 'ar_d' => 'نقارن البدائل القانونية والهندسية وفق احتياجات المجموعة.', 'en_t' => 'Source the Optimal Land', 'en_d' => 'We evaluate prime plots matching the group\'s criteria.'],
                    ['ar_t' => 'ندرس المشروع هندسياً ومالياً', 'ar_d' => 'ندرس التصميم والتكلفة التقديرية والجدول الزمني للتنفيذ.', 'en_t' => 'Engineering & Cost Study', 'en_d' => 'Transparent architectural feasibility and cost breakdown.'],
                    ['ar_t' => 'نعتمد النموذج والهيكل القانوني', 'ar_d' => 'تتضح كافة التفاصيل في وثائق وعقود موثقة قبل أي التزام.', 'en_t' => 'Approve Legal Structure', 'en_d' => 'Every contract and banking rule is signed off transparently.'],
                    ['ar_t' => 'نبدأ التنفيذ بإشراف ورقابة كاملة', 'ar_d' => 'حساب بنكي موحد وتقارير تقدم دورية حتى تمام الإنشاء.', 'en_t' => 'Transparent Construction', 'en_d' => 'Unified project account and milestone progress reporting.'],
                    ['ar_t' => 'نصل إلى الهدف: بيت مناسب بسعر أكثر عدلاً', 'ar_d' => 'استلام وحدتك السكنية بتوفير حقيقي وقيمة استثمارية مضاعفة.', 'en_t' => 'Keys to Your Home at Cost', 'en_d' => 'Handover of your residence with substantial built-in equity.'],
                ],
            ],
            'projects_section' => [
                'eyebrow' => ['ar' => 'الفرص المفتوحة حالياً', 'en' => 'Live Cost-Ownership Opportunities'],
                'title' => ['ar' => 'المشاريع الحالية', 'en' => 'Current Projects'],
                'subtitle' => ['ar' => 'استعرض مشاريع اتحاد الملاك الجارية حالياً بسعر التكلفة، وسابقة أعمال فريقنا الهندسي.', 'en' => 'Explore active owners-union residences built at genuine cost alongside our engineering track record.'],
                'cta_all' => ['ar' => 'تصفح جميع المشاريع', 'en' => 'Explore All Projects'],
            ],
            'models_section' => [
                'eyebrow' => ['ar' => '٠٨ / بدائل متعددة حسب احتياج المجموعة', 'en' => '08 / Flexible Architectural Models'],
                'title' => ['ar' => 'والقرار يبدأ من احتياجات المشاركين.', 'en' => 'Every Model Starts From Member Needs.'],
                'subtitle' => ['ar' => 'نختار النموذج المعماري الأنسب لطبيعة المجموعة ومساحة الأرض والميزانية المستهدفة.', 'en' => 'We tailor the architectural typology to fit each founding group\'s plot and housing goals.'],
            ],
            'first100' => [
                'eyebrow' => ['ar' => '٠٩ / مجموعة البداية', 'en' => '09 / Founding Families Cohort'],
                'title' => ['ar' => 'أول 100 أسرة', 'en' => 'First 100 Families'],
                'subtitle' => ['ar' => 'أول 100 أسرة... مش مجرد أرقام', 'en' => 'More than numbers — the founding community'],
                'description' => ['ar' => 'مِلك لا يبدأ بآلاف المشترين، بل يبدأ بمجموعة من الأسر لديها نفس الحلم: أن تملك بيتاً جيداً بسعر أكثر عدلاً.', 'en' => 'MELK begins with a focused circle of families united by one clear goal: owning a quality home at an honest cost.'],
                'disclaimer' => ['ar' => 'تُحدّد جميع المزايا التعاقدية والمالية بوضوح كامل في وثائق كل مشروع قبل أي التزام.', 'en' => 'All contractual and financial terms are clearly detailed in each project\'s legal documentation prior to commitment.'],
                'perks' => [
                    [
                        'ar' => 'أولوية المشاركة في المشاريع الجديدة قبل الطرح العام',
                        'en' => 'Priority access to new projects ahead of public launch',
                        'desc_ar' => 'تحصل أسر مجموعة البداية على دعوة مبكرة للمشاركة في المشروعات الجديدة قبل الإعلان العام عنها، مما يمنحهم فرصة اختيار أفضل المواقع والمساحات منذ اللحظة الأولى.',
                        'desc_en' => 'Founding cohort families receive early invitations to new projects ahead of public announcements, securing first access to prime locations and layouts.',
                    ],
                    [
                        'ar' => 'أولوية معرفة الفرص والأراضي المتاحة وتفاصيل التكلفة',
                        'en' => 'Early access to vetted land opportunities and cost sheets',
                        'desc_ar' => 'اطّلاع مباشر ومسبق على دراسات قطع الأراضي المقترحة، التكلفة التقديرية للمتر، وجدول التدفقات المالية قبل فتح باب الانضمام للجمهور.',
                        'desc_en' => 'Direct early access to shortlisted land plots, estimated per-meter build cost breakdowns, and transparent cash-flow schedules prior to public release.',
                    ],
                    [
                        'ar' => 'المشاركة المباشرة في تحديد احتياجات ومساحات المشروع',
                        'en' => 'Direct voice in shaping project specs and unit layouts',
                        'desc_ar' => 'تشارك مجموعة البداية برأيها المباشر في تحديد المساحات المطلوبة، توزيع الغرف، ومستوى التشطيبات والمرافق بما يتوافق مع احتياج الأسرة الحقيقي.',
                        'desc_en' => 'Founding members actively shape unit sizes, bedroom layouts, finishing specs, and shared amenities around genuine family needs.',
                    ],
                    [
                        'ar' => 'أولوية في مراحل الاختيار والتخصيص وفق قواعد الاتحاد',
                        'en' => 'Priority unit selection under transparent union rules',
                        'desc_ar' => 'ترتيب واضح وعادل يمنح المؤسسين أولوية اختيار الأدوار والواجهات وفق لائحة اتحاد الملاك المعتمدة وبكل شفافية أمام جميع الأعضاء.',
                        'desc_en' => 'A clear, transparent priority order giving founding members first choice of floor levels and orientations under ratified union bylaws.',
                    ],
                    [
                        'ar' => 'مزايا إطلاق خاصة لمجموعة البداية المؤسسة',
                        'en' => 'Founding-member privileges for the initial launch cohort',
                        'desc_ar' => 'تيسيرات ومزايا حصرية لأول 100 أسرة في المراحل التأسيسية، وتُوثّق كافة بنودها بوضوح تام في العقود المعتمدة قبل أي التزام.',
                        'desc_en' => 'Exclusive launch privileges for the first 100 families across founding milestones, fully documented in ratified project contracts prior to any commitment.',
                    ],
                ],
            ],
            'governance' => [
                'eyebrow' => ['ar' => '١١ / الضمانات القانونية والمالية', 'en' => '11 / Financial & Legal Governance'],
                'title' => ['ar' => 'فلوسك لها نظام... مش مجرد تحويل', 'en' => 'Your Money Follows a System — Not Blind Transfers'],
                'description' => ['ar' => 'الهدف ليس فقط أن نبني مشروعاً بتكلفة أقل... بل أن نبني منظومة أكثر وضوحاً وانضباطاً تحمي حق كل مشارك بعقود موثقة ومراقب حسابات واستشاري هندسي.', 'en' => 'Our mission isn\'t just building for less — it is establishing disciplined governance with authenticated contracts, auditing, and engineering oversight.'],
                'guarantees' => [
                    ['ar' => 'حماية قانونية', 'en' => 'Legal Protection'],
                    ['ar' => 'وضوح في مراحل المشروع', 'en' => 'Full Stage Clarity'],
                    ['ar' => 'مجتمع ملاك حقيقيين', 'en' => 'Real Co-Owners'],
                ],
                'nodes' => [
                    ['ar' => 'المشارك (عضو الاتحاد)', 'en' => 'Co-Owner Member'],
                    ['ar' => 'حساب بنكي موحد ومستقل للمشروع', 'en' => 'Dedicated Unified Project Bank Account'],
                    ['ar' => 'مصروفات معتمدة ومراجعة', 'en' => 'Approved & Audited Disbursements'],
                    ['ar' => 'موردون / مقاولون / استشاري هندسي وقانوني', 'en' => 'Suppliers / Contractors / Independent Advisors'],
                    ['ar' => 'تقارير دورية ومراجعة محاسبية مفتوحة', 'en' => 'Periodic Open Financial & Engineering Reports'],
                ],
                'timeline_eyebrow' => ['ar' => '١٣ / كل خطوة لها مكانها', 'en' => '13 / Every Step Has Its Place'],
                'timeline_title' => ['ar' => 'من أول خطوة... لحد مفتاح بيتك', 'en' => 'From Your First Step... To Your Front Door Key'],
                'timeline' => [
                    ['ar' => 'سجّل', 'en' => 'Register'],
                    ['ar' => 'نستمع', 'en' => 'Listen'],
                    ['ar' => 'نحلل', 'en' => 'Analyze'],
                    ['ar' => 'نخطط', 'en' => 'Plan'],
                    ['ar' => 'نعتمد', 'en' => 'Approve'],
                    ['ar' => 'نبني', 'en' => 'Build'],
                    ['ar' => 'نملك', 'en' => 'Own'],
                ],
            ],
            'testimonials_section' => [
                'eyebrow' => ['ar' => 'تجارب حقيقية', 'en' => 'Real Stories'],
                'title' => ['ar' => 'اسمعها منهم.', 'en' => 'Hear It From Them.'],
                'subtitle' => ['ar' => 'مشاركون وملاك حقيقيون يشاركون تجربتهم في البناء بسعر التكلفة مع مِلك.', 'en' => 'Real families and co-owners sharing their journey building at true cost with MELK.'],
            ],
            'faq_section' => [
                'eyebrow' => ['ar' => '١٥ / اسأل قبل ما تقرر', 'en' => '15 / Ask Before You Decide'],
                'title' => ['ar' => 'كل الأسئلة اللي ممكن تيجي في بالك', 'en' => 'Frequently Asked Questions'],
                'subtitle' => ['ar' => 'إجابات واضحة ومباشرة حول نموذج التملك التشاركي، الضمانات القانونية، والحساب البنكي الموحد.', 'en' => 'Clear, direct answers about cooperative home ownership, legal safeguards, and unified project banking.'],
            ],
            'lead_form' => [
                'eyebrow' => ['ar' => '١٧ / أنت نقطة البداية', 'en' => '17 / You Are the Starting Point'],
                'title' => ['ar' => 'خلينا نعرفك', 'en' => 'Let Us Know Your Goal'],
                'description' => ['ar' => 'البيت المناسب يبدأ بفهم احتياجك. شاركنا المنطقة التي تفضلها، وقدرتك الشرائية، والتوقيت الأقرب لك.', 'en' => 'Your right home starts with your real needs. Share your preferred area, budget range, and ideal timeline.'],
                'next_title' => ['ar' => 'وبعدها؟', 'en' => 'What happens next?'],
                'next_body' => ['ar' => 'نراجع احتياجاتك بدقة، ونتواصل معك لتوضيح الفرص الجارية والمقبلة الأقرب لميزانيتك وموقعك بكل شفافية ودون أي التزام.', 'en' => 'We review your criteria and connect with you directly to share matching live or upcoming projects transparently with zero obligation.'],
                'submit_label' => ['ar' => 'ابدأ مع مِلك', 'en' => 'Start With MELK'],
                'disclaimer' => ['ar' => 'التسجيل مجاني بالكامل، ولا يعني حجز وحدة أو أي التزام مالي أو تعاقدي.', 'en' => 'Registration is 100% free with no unit reservation or binding commitment.'],
            ],
            'closing' => [
                'blog_eyebrow' => ['ar' => 'المدونة', 'en' => 'Blog'],
                'blog_title' => ['ar' => 'مدونة مِلك العقارية', 'en' => 'MELK Real Estate Insights'],
                'statement' => ['ar' => 'مش بنبيع لك حلم جاهز. بنشاركك في صناعة فرصة حقيقية للامتلاك.', 'en' => 'We don\'t sell inflated promises — we partner with you to build real home ownership.'],
                'footer_description' => ['ar' => 'نموذج عقاري تشاركي قائم على الشفافية وبناء المسكن بسعر التكلفة الحقيقي، بضمانات قانونية وحساب بنكي موحد لكل مشروع.', 'en' => 'A transparent cooperative real-estate ownership platform uniting families to build homes at genuine cost with unified banking and legal protection.'],
            ],
            'page_projects' => [
                'eyebrow' => ['ar' => 'مِلك — نشارك. نبني. نملك.', 'en' => 'MELK — Share. Build. Own.'],
                'title' => ['ar' => 'المشاريع', 'en' => 'Projects'],
                'subtitle' => ['ar' => 'استعرض مشاريع اتحاد الملاك الجارية حالياً بسعر التكلفة، وسابقة أعمال فريقنا الهندسي.', 'en' => 'Explore active owners-union residences built at genuine cost alongside our engineering track record.'],
                'tab_current' => ['ar' => 'المشاريع الحالية', 'en' => 'Current Projects'],
                'tab_completed' => ['ar' => 'المشاريع السابقة', 'en' => 'Completed Projects'],
                'related_title' => ['ar' => 'مشاريع أخرى قد تهمك', 'en' => 'More Projects You May Like'],
            ],
            'page_blog' => [
                'eyebrow' => ['ar' => 'المدونة', 'en' => 'Blog'],
                'title' => ['ar' => 'مدونة مِلك العقارية', 'en' => 'MELK Real Estate Insights'],
                'subtitle' => ['ar' => 'مقالات وأدلة عملية حول اتحاد الملاك، التملك بسعر التكلفة، والضمانات القانونية في السوق العقاري المصري.', 'en' => 'Practical guides on owners unions, build-at-cost economics, and legal safeguards in Egypt.'],
                'cta_title' => ['ar' => 'احسب توفيرك وسجّل اهتمامك مجاناً', 'en' => 'Calculate Your Savings & Register Free'],
                'cta_subtitle' => ['ar' => 'سجّل رقمك وهيتواصل معاك مستشارنا العقاري بكل تفاصيل الطرح الحالي.', 'en' => 'Leave your number and our real-estate advisor will share full details on open opportunities.'],
            ],
            'page_contact' => [
                'eyebrow' => ['ar' => 'تواصل معنا', 'en' => 'Contact Us'],
                'title' => ['ar' => 'تواصل مع فريق مِلك', 'en' => 'Connect With the MELK Team'],
                'subtitle' => ['ar' => 'يسعدنا الإجابة على كافة استفساراتك حول الفرص الحالية، الهيكل القانوني، أو حجز موعد لمعاينة الموقع.', 'en' => 'Have questions about open projects, legal governance, or want to book a site visit? We are here to help.'],
                'form_button' => ['ar' => 'إرسال الرسالة', 'en' => 'Send Message'],
            ],
            'transparency' => [
                'show_section' => true,
                'popup_enabled' => true,
                'eyebrow' => ['ar' => '١٠ / الشفافية الكاملة — بوابة الملاك المباشرة', 'en' => '10 / Full Transparency — Live Co-Owners Portal'],
                'title' => ['ar' => 'تابع كل جنيه وكل مرحلة بناء في مشروعك... لحظة بلحظة', 'en' => 'Track Every Pound & Every Build Stage Live — 24/7'],
                'badge' => ['ar' => 'شفافية بنكية وهندسية 100%', 'en' => '100% Banking & Build Transparency'],
                'cta_primary' => ['ar' => 'سجّل وانضم لأقرب اتحاد ملاك', 'en' => 'Join the Next Owners Union'],
                'cta_portal' => ['ar' => 'دخول بوابة الملاك', 'en' => 'Co-Owners Portal Login'],
                'pillars' => [
                    [
                        'ar_t' => 'حساب بنكي مستقل لكل مشروع',
                        'ar_d' => 'لا تُخلط أموال مشروع بآخر أبداً — ترى إجمالي الرصيد والمنصرف والمتبقي بالجنيه تحت إشراف مراقب الحسابات.',
                        'en_t' => 'Dedicated Bank Account Per Building',
                        'en_d' => 'Funds are never commingled — view total pool, audited disbursements, and live remaining balance anytime.',
                    ],
                    [
                        'ar_t' => 'كشف حسابك ودفعاتك الشخصية',
                        'ar_d' => 'تابع مدفوعاتك المرتبطة بكل مرحلة (شراء الأرض ← الحفر ← الدور الأول ← التشطيب) مع إيصالاتك المعتمدة.',
                        'en_t' => 'Personal Installments & Receipts',
                        'en_d' => 'Track every personal payment linked to exact construction stages (Land, Excavation, Structure) with receipts.',
                    ],
                    [
                        'ar_t' => 'جروب اتحاد الملاك ومراحل البناء',
                        'ar_d' => 'شاهد تقدم التنفيذ بصور وفيديوهات حقيقية من أرض الموقع وموقع الأرض على الخريطة مع كافة الشركاء.',
                        'en_t' => 'Co-Owners Group & Live Site Media',
                        'en_d' => 'Follow real construction milestones with verified site photos, video walkthroughs, and exact map coordinates.',
                    ],
                    [
                        'ar_t' => 'لوحة المشاكل والحلول والتشاور الجماعي',
                        'ar_d' => 'أي تحدٍ هندسي أو قرار تنفيذي يُطرح بشفافية داخل جروب المشروع لنفكر ونقرر الحلول معاً كشركاء حقيقيين.',
                        'en_t' => 'Collaborative Issues & Decisions Board',
                        'en_d' => 'Every engineering challenge or decision is shared openly inside your union group so co-owners collaborate together.',
                    ],
                ],
                'popup_badge' => ['ar' => 'ميزة حصرية من مِلك', 'en' => 'Exclusive MELK Guarantee'],
                'popup_title' => ['ar' => 'شفافية مطلقة: شوف فلوسك ومشروعك لحظة بلحظة!', 'en' => 'Radical Transparency: Watch Your Money & Building Live!'],
                'popup_body' => ['ar' => 'في مِلك، أنت لست مجرد مشتري — أنت شريك ومالك فعلي. فور تعاقدك، تستلم حسابك في «بوابة الملاك» لمتابعة الحساب البنكي المستقل للمشروع، دفعاتك، مراحل البناء بالصور والفيديو، والمناقشة المباشرة مع باقي الملاك.', 'en' => 'At MELK, you are not just a buyer — you are a co-owner. Receive your personal Owner Portal to monitor the dedicated project bank account, live site photos/videos, payments, and union discussions 24/7.'],
                'popup_cta_primary' => ['ar' => 'اكتشف بوابة الشفافية', 'en' => 'Explore Transparency Portal'],
                'popup_cta_secondary' => ['ar' => 'سجّل اهتمامك مجاناً', 'en' => 'Register Interest Free'],
            ],
        ];
    }
}
