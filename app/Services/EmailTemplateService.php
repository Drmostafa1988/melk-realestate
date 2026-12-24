<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\EmailTemplate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

final class EmailTemplateService
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly HtmlSanitizerService $sanitizer,
    ) {}

    private bool $seededInRequest = false;

    /** Ensure all default Melk email templates exist idempotently. */
    public function ensureSeeded(): void
    {
        if ($this->seededInRequest) {
            return;
        }

        if (! Schema::hasTable('email_templates')) {
            return;
        }

        $catalog = $this->defaultCatalog();
        $existingKeys = EmailTemplate::query()->pluck('key')->all();

        if (count($existingKeys) >= count($catalog)) {
            $missing = array_diff(array_keys($catalog), $existingKeys);
            if ($missing === []) {
                $this->seededInRequest = true;

                return;
            }
        }

        foreach ($catalog as $key => $tpl) {
            if (! in_array($key, $existingKeys, true)) {
                EmailTemplate::query()->firstOrCreate(
                    ['key' => $key],
                    $tpl
                );
            }
        }

        $this->seededInRequest = true;
    }

    /** @return Collection<int, EmailTemplate> */
    public function allTemplates(): Collection
    {
        $this->ensureSeeded();

        return EmailTemplate::query()
            ->orderByRaw("CASE WHEN category = 'automated' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();
    }

    public function findByKey(string $key): ?EmailTemplate
    {
        $this->ensureSeeded();

        return EmailTemplate::query()->where('key', $key)->first();
    }

    public function resetToDefault(EmailTemplate $template): EmailTemplate
    {
        $catalog = $this->defaultCatalog();
        if (isset($catalog[$template->key])) {
            $template->update($catalog[$template->key]);
        }

        return $template->fresh() ?? $template;
    }

    /**
     * Render a template with safe variable interpolation + Melk Branded Master HTML Layout.
     *
     * @param  array<string, string>  $variables
     * @return array{subject: string, preheader: string, html: string, cta_label: string, cta_url: string}
     */
    public function render(
        EmailTemplate $template,
        array $variables,
        string $locale = 'ar',
        ?string $overrideSubject = null,
        ?string $overrideBody = null,
        ?string $overrideCtaLabel = null,
        ?string $overrideCtaUrl = null,
    ): array {
        $loc = $locale === 'en' ? 'en' : 'ar';
        $allVars = array_merge($this->globalVariables($loc), $variables);

        $rawSubject = $overrideSubject !== null && trim($overrideSubject) !== ''
            ? $overrideSubject
            : $template->subjectFor($loc);

        $rawPreheader = $template->preheaderFor($loc);

        $rawBody = $overrideBody !== null && trim($overrideBody) !== ''
            ? $overrideBody
            : $template->bodyFor($loc);

        $rawCtaLabel = $overrideCtaLabel !== null
            ? $overrideCtaLabel
            : $template->ctaLabelFor($loc);

        $rawCtaUrl = $overrideCtaUrl !== null
            ? $overrideCtaUrl
            : (string) ($template->cta_url_placeholder ?? '');

        $subject = $this->stripCrlf($this->interpolatePlain($rawSubject, $allVars));
        $preheader = $this->stripCrlf($this->interpolatePlain($rawPreheader, $allVars));
        $ctaLabel = trim($this->interpolatePlain($rawCtaLabel, $allVars));
        $ctaUrl = $this->sanitizeUrl($this->interpolatePlain($rawCtaUrl, $allVars));

        $bodyHtml = $this->formatBodyHtml($rawBody, $allVars);

        $html = view('emails.melk-branded', [
            'locale' => $loc,
            'isRtl' => $loc === 'ar',
            'subject' => $subject,
            'preheader' => $preheader,
            'bodyHtml' => $bodyHtml,
            'ctaLabel' => $ctaLabel,
            'ctaUrl' => $ctaUrl,
            'brandName' => $loc === 'en' ? 'MELK Real Estate' : 'مِلك للتطوير والتملك العقاري',
            'brandTagline' => $loc === 'en' ? 'Share. Build. Own.' : 'نشارك. نبني. نملك.',
            'contactPhone' => (string) $this->settings->get('contact.phone_primary', ''),
            'contactEmail' => (string) $this->settings->get('contact.email', ''),
            'contactAddress' => (string) $this->settings->get("contact.address.{$loc}", ''),
            'whatsappUrl' => $allVars['whatsapp_url'] ?? '',
            'siteUrl' => url('/'),
        ])->render();

        return [
            'subject' => $subject !== '' ? $subject : ($loc === 'en' ? 'MELK Real Estate' : 'مِلك للتملك العقاري'),
            'preheader' => $preheader,
            'html' => $html,
            'cta_label' => $ctaLabel,
            'cta_url' => $ctaUrl,
        ];
    }

    /** @return array<string, string> */
    public function sampleVariables(string $locale = 'ar'): array
    {
        $isEn = $locale === 'en';

        return array_merge($this->globalVariables($locale), [
            'client_name' => $isEn ? 'Ahmed Mahmoud' : 'أحمد محمود السعيد',
            'client_phone' => '01012345678',
            'client_email' => 'ahmed.mahmoud@example.com',
            'preferred_city' => $isEn ? 'New October / Sheikh Zayed' : 'أكتوبر الجديدة — الشيخ زايد',
            'budget_tier' => $isEn ? '2–3M EGP' : '2-3 مليون',
            'calculator_budget' => $isEn ? '3,000,000 EGP' : '3,000,000 ج.م',
            'saving_amount' => $isEn ? '1,650,000 EGP' : '1,650,000 ج.م',
            'property_type' => $isEn ? 'Apartment' : 'شقة سكنية',
            'target_timeline' => $isEn ? 'Soon (0–6 months)' : 'قريباً (خلال 6 أشهر)',
            'source_page' => $isEn ? 'Savings Calculator' : 'حاسبة التوفير',
            'lead_message' => $isEn ? 'Looking for a 150 sqm family unit.' : 'أبحث عن شقة عائلية 150 متر بتسليم خلال سنتين.',
            'project_name' => $isEn ? 'MELK October Residence B2-31' : 'مشروع مِلك أكتوبر الجديدة B2-31',
            'project_code' => 'B2-31',
            'project_url' => url('/projects'),
            'brochure_url' => url('/projects'),
            'lead_admin_url' => url('/admin/leads'),
            'agent_name' => 'أ. سلمى طارق',
            'assigned_by' => 'أ. كريم نبيل',
            'user_name' => 'أ. محمد عادل',
            'user_email' => 'm.adel@melkrealestate.eg',
            'user_role' => 'مسؤول مبيعات',
            'temp_password' => 'Melk@2026!Demo',
            'admin_login_url' => url('/admin/login'),
            'custom_note' => $isEn ? 'Looking forward to speaking with you soon.' : 'يسعدنا تواصلك معنا وتحديد موعد جلسة توضيحية في أقرب وقت يناسبك.',
        ]);
    }

    /** @return array<string, string> */
    private function globalVariables(string $locale): array
    {
        $waDigits = preg_replace('/\D+/', '', (string) $this->settings->get('contact.whatsapp_number', '201000000000')) ?: '201000000000';

        return [
            'brand_name' => $locale === 'en' ? 'MELK Real Estate' : 'مِلك للتملك العقاري',
            'site_url' => url('/'),
            'whatsapp_url' => 'https://wa.me/'.$waDigits,
            'support_phone' => (string) $this->settings->get('contact.phone_primary', ''),
            'support_email' => (string) $this->settings->get('contact.email', ''),
        ];
    }

    /** @param array<string, string> $variables */
    private function interpolatePlain(string $text, array $variables): string
    {
        return (string) preg_replace_callback('/\{([a-z0-9_]+)\}/i', static function (array $m) use ($variables): string {
            $k = strtolower($m[1]);

            return array_key_exists($k, $variables) ? (string) $variables[$k] : '';
        }, $text);
    }

    /**
     * Converts clean line-broken template text (or safe basic HTML) into crisp email HTML
     * while strictly escaping every interpolated variable to prevent HTML/XSS injection.
     *
     * @param  array<string, string>  $variables
     */
    private function formatBodyHtml(string $templateBody, array $variables): string
    {
        $hasHtmlTags = preg_match('/<\s*(p|br|ul|ol|li|strong|b|em|h[1-6]|div|table)\b/i', $templateBody) === 1;

        if ($hasHtmlTags) {
            $escapedVars = [];
            foreach ($variables as $k => $v) {
                $escapedVars[$k] = e((string) $v);
            }
            $interpolated = $this->interpolatePlain($templateBody, $escapedVars);

            return $this->sanitizer->clean($interpolated);
        }

        // Plain multi-paragraph text mode: convert double newlines to <p>, single newlines to <br>
        $normalized = str_replace(["\r\n", "\r"], "\n", trim($templateBody));
        $paragraphs = preg_split("/\n{2,}/", $normalized) ?: [$normalized];
        $htmlParts = [];

        foreach ($paragraphs as $para) {
            $para = trim($para);
            if ($para === '') {
                continue;
            }
            $escaped = e($para);
            $interpolated = (string) preg_replace_callback('/\{([a-z0-9_]+)\}/i', static function (array $m) use ($variables): string {
                $k = strtolower($m[1]);

                return array_key_exists($k, $variables) ? e((string) $variables[$k]) : '';
            }, $escaped);

            // Allow lightweight **bold** emphasis for clean executive readability
            $interpolated = (string) preg_replace('/\*\*(.+?)\*\*/u', '<strong style="color:#12412D;">$1</strong>', $interpolated);
            $interpolated = nl2br($interpolated, false);

            $htmlParts[] = '<p style="margin:0 0 14px 0;line-height:1.85;color:#1D4230;font-size:15px;">'.$interpolated.'</p>';
        }

        return implode("\n", $htmlParts);
    }

    private function sanitizeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        if (! preg_match('#^https?://#i', $url)) {
            return '';
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false ? $url : '';
    }

    private function stripCrlf(string $value): string
    {
        return trim(str_replace(["\r", "\n", "\0"], ' ', $value));
    }

    /** @return array<string, array<string, mixed>> */
    public function defaultCatalog(): array
    {
        return [
            'admin_new_lead' => [
                'name_ar' => 'تنبيه الإدارة والمبيعات بعميل جديد',
                'description_ar' => 'يُرسل تلقائياً فور تسجيل أي عميل جديد من الموقع (الهيرو، حاسبة التوفير، خلينا نعرفك، صفحة مشروع، أو تواصل معنا).',
                'category' => 'automated',
                'audience' => 'admin',
                'is_active' => true,
                'subject_ar' => 'عميل جديد عبر مِلك: {client_name} ({source_page})',
                'subject_en' => 'New MELK Lead: {client_name} ({source_page})',
                'preheader_ar' => 'تم استلام طلب تسجيل اهتمام جديد — يرجى المراجعة والتواصل السريع.',
                'preheader_en' => 'A new real estate interest lead has been submitted.',
                'body_ar' => "مرحباً فريق مِلك،\n\nتم تسجيل عميل جديد على المنصة بالبيانات التالية:\n\n• **الاسم:** {client_name}\n• **الموبايل / واتساب:** {client_phone}\n• **البريد الإلكتروني:** {client_email}\n• **المنطقة المفضلة:** {preferred_city}\n• **شريحة الميزانية:** {budget_tier}\n• **المشروع المختار:** {project_name}\n• **التوفير المقدر بالحاسبة:** {saving_amount}\n• **المصدر:** {source_page}\n\n**رسالة العميل:** {lead_message}\n\nيفضّل التواصل خلال أول 15 دقيقة لتحقيق أعلى نسبة تحويل.",
                'body_en' => "Hello MELK Team,\n\nA new lead has registered:\n\n• **Name:** {client_name}\n• **Phone:** {client_phone}\n• **Email:** {client_email}\n• **Preferred City:** {preferred_city}\n• **Budget:** {budget_tier}\n• **Project:** {project_name}\n• **Estimated Savings:** {saving_amount}\n• **Source:** {source_page}",
                'cta_label_ar' => 'فتح ملف العميل في لوحة التحكم',
                'cta_label_en' => 'Open Lead in Admin CRM',
                'cta_url_placeholder' => '{lead_admin_url}',
                'available_variables' => ['client_name', 'client_phone', 'client_email', 'preferred_city', 'budget_tier', 'calculator_budget', 'saving_amount', 'property_type', 'target_timeline', 'project_name', 'source_page', 'lead_message', 'lead_admin_url'],
            ],
            'client_lead_welcome' => [
                'name_ar' => 'رسالة الترحيب التلقائية للعميل',
                'description_ar' => 'تُرسل تلقائياً للعميل فور التسجيل إذا أدخل بريده الإلكتروني، بلغة تسجيله (عربي أو إنجليزي) مع ملخص المشروع أو التوفير.',
                'category' => 'automated',
                'audience' => 'client',
                'is_active' => true,
                'subject_ar' => 'أهلاً بك في مِلك يا {client_name} — تم استلام تسجيل اهتمامك بنجاح',
                'subject_en' => 'Welcome to MELK, {client_name} — Your Interest Is Registered',
                'preheader_ar' => 'شكراً لتواصلك مع مِلك — نشارك. نبني. نملك.',
                'preheader_en' => 'Thank you for registering with MELK Cooperative Real Estate.',
                'body_ar' => "أهلاً بك أستاذ **{client_name}**،\n\nشكراً لتسجيل اهتمامك في **مِلك للتملك العقاري بسعر التكلفة**. تم استلام بياناتك بنجاح، وسيقوم أحد مستشارينا العقاريين بالتواصل معك قريباً على الرقم **{client_phone}** لتوضيح أحدث الطروحات والتفاصيل القانونية والمالية.\n\n• **المنطقة المفضلة:** {preferred_city}\n• **المشروع:** {project_name}\n• **التوفير التقديري:** {saving_amount}\n\nفي انتظار مكالمتنا، يمكنك التواصل معنا مباشرة عبر واتساب في أي وقت.",
                'body_en' => "Hello **{client_name}**,\n\nThank you for registering your interest with **MELK Cooperative Real Estate**. Our advisory team has received your inquiry and will contact you shortly on **{client_phone}** with transparent cost-ownership details.\n\n• **Preferred Area:** {preferred_city}\n• **Project:** {project_name}\n• **Estimated Savings:** {saving_amount}\n\nYou can also reach our advisors directly on WhatsApp anytime.",
                'cta_label_ar' => 'تواصل معنا عبر واتساب الآن',
                'cta_label_en' => 'Chat With Us on WhatsApp',
                'cta_url_placeholder' => '{whatsapp_url}',
                'available_variables' => ['client_name', 'client_phone', 'preferred_city', 'budget_tier', 'saving_amount', 'project_name', 'brochure_url', 'whatsapp_url', 'site_url'],
            ],
            'agent_lead_assigned' => [
                'name_ar' => 'تنبيه إسناد عميل لمسؤول مبيعات',
                'description_ar' => 'يُرسل تلقائياً لمسؤول المبيعات فور إسناد عميل جديد إليه من لوحة الـ CRM.',
                'category' => 'automated',
                'audience' => 'team',
                'is_active' => true,
                'subject_ar' => 'تم إسناد عميل جديد إليك: {client_name}',
                'subject_en' => 'New Lead Assigned to You: {client_name}',
                'preheader_ar' => 'يرجى مراجعة ملف العميل وبدء المتابعة.',
                'preheader_en' => 'Please review the lead profile and follow up.',
                'body_ar' => "مرحباً **{agent_name}**،\n\nقام **{assigned_by}** بإسناد العميل التالي إليك للمتابعة:\n\n• **اسم العميل:** {client_name}\n• **الموبايل:** {client_phone}\n• **البريد الإلكتروني:** {client_email}\n• **المنطقة والميزانية:** {preferred_city} — {budget_tier}\n• **المشروع:** {project_name}\n\nيرجى تسجيل نتيجة أول مكالمة وتحديد موعد المتابعة القادم داخل سجل العميل.",
                'body_en' => "Hello **{agent_name}**,\n\n**{assigned_by}** assigned a lead to you:\n\n• **Lead:** {client_name}\n• **Phone:** {client_phone}\n• **Project:** {project_name}",
                'cta_label_ar' => 'فتح ملف العميل الآن',
                'cta_label_en' => 'Open Lead Profile',
                'cta_url_placeholder' => '{lead_admin_url}',
                'available_variables' => ['agent_name', 'assigned_by', 'client_name', 'client_phone', 'client_email', 'preferred_city', 'budget_tier', 'project_name', 'lead_admin_url'],
            ],
            'team_user_welcome' => [
                'name_ar' => 'ترحيب بحساب موظف جديد في الداشبورد',
                'description_ar' => 'يُرسل عند إنشاء حساب جديد في «الفريق والصلاحيات» عند تفعيل خيار إرسال بيانات الدخول.',
                'category' => 'automated',
                'audience' => 'team',
                'is_active' => true,
                'subject_ar' => 'تم تفعيل حسابك في لوحة إدارة مِلك',
                'subject_en' => 'Your MELK Admin Account Is Ready',
                'preheader_ar' => 'بيانات الدخول إلى بوابة الإدارة التنفيذية لمنصة مِلك.',
                'preheader_en' => 'Login credentials for the MELK Executive Dashboard.',
                'body_ar' => "أهلاً بك يا **{user_name}** في فريق **مِلك**،\n\nتم إنشاء حسابك الإداري بنجاح بالصلاحيات المخصصة لدورك الوظيفي:\n\n• **الدور الوظيفي:** {user_role}\n• **البريد الإلكتروني للدخول:** {user_email}\n• **كلمة المرور المبدئية:** {temp_password}\n\nننصح بتغيير كلمة المرور بعد أول تسجيل دخول حفاظاً على أمان الحساب.",
                'body_en' => "Welcome **{user_name}**,\n\nYour MELK Admin account is ready:\n• **Role:** {user_role}\n• **Email:** {user_email}\n• **Temporary Password:** {temp_password}",
                'cta_label_ar' => 'تسجيل الدخول إلى لوحة التحكم',
                'cta_label_en' => 'Login to Dashboard',
                'cta_url_placeholder' => '{admin_login_url}',
                'available_variables' => ['user_name', 'user_email', 'user_role', 'temp_password', 'admin_login_url'],
            ],
            'manual_project_brochure' => [
                'name_ar' => 'إرسال بروشور وتفاصيل مشروع للعميل (يدوي)',
                'description_ar' => 'يُستخدم من داخل ملف العميل في الـ CRM لإرسال بروشور PDF وملخص مشروع محدد بضغطة زر.',
                'category' => 'manual',
                'audience' => 'client',
                'is_active' => true,
                'subject_ar' => 'بروشور وتفاصيل {project_name} — مِلك للتملك بسعر التكلفة',
                'subject_en' => 'Brochure & Details for {project_name} — MELK Real Estate',
                'preheader_ar' => 'إليك كتيّب المشروع التفصيلي والمساحات والضمانات القانونية.',
                'preheader_en' => 'Here is the detailed brochure and unit specifications.',
                'body_ar' => "أستاذ **{client_name}**، تحية طيبة،\n\nسعدنا جداً بتواصلك مع فريق **مِلك**. بناءً على اهتمامك، نشارك معك كافة تفاصيل **{project_name}** (كود: {project_code})، بما يشمل المساحات المتاحة، مراحل التنفيذ، وهيكل التكلفة الشفاف.\n\n{custom_note}\n\nيمكنك تحميل البروشور أو استعراض صفحة المشروع الكاملة من الزر بالأسفل، ويسعدنا الرد على أي استفسار عبر الهاتف أو واتساب.",
                'body_en' => "Dear **{client_name}**,\n\nThank you for connecting with the **MELK** team. As requested, we are sharing the complete details and brochure for **{project_name}** ({project_code}).\n\n{custom_note}\n\nUse the button below to view or download the project brochure anytime.",
                'cta_label_ar' => 'استعراض المشروع وتحميل البروشور',
                'cta_label_en' => 'View Project & Download Brochure',
                'cta_url_placeholder' => '{brochure_url}',
                'available_variables' => ['client_name', 'project_name', 'project_code', 'project_url', 'brochure_url', 'custom_note', 'whatsapp_url'],
            ],
            'manual_followup' => [
                'name_ar' => 'رسالة متابعة وتأكيد موعد مكالمة / جلسة توضيحية (يدوي)',
                'description_ar' => 'يُستخدم من ملف العميل لتأكيد موعد جلسة تعريفية أو متابعة بعد أول تواصل.',
                'category' => 'manual',
                'audience' => 'client',
                'is_active' => true,
                'subject_ar' => 'متابعة طلبك مع فريق مِلك — {client_name}',
                'subject_en' => 'Following Up on Your MELK Inquiry — {client_name}',
                'preheader_ar' => 'فريق مِلك جاهز للإجابة على استفساراتك وترتيب الجلسة التوضيحية.',
                'preheader_en' => 'Our MELK advisors are ready to assist you.',
                'body_ar' => "أهلاً أستاذ **{client_name}**،\n\nنتواصل معك بخصوص تسجيل اهتمامك في **مِلك للتملك العقاري بسعر التكلفة** لمنطقة **{preferred_city}**.\n\n{custom_note}\n\nيمكنك الرد مباشرة على هذا البريد أو مراسلتنا على واتساب لتحديد الموعد الأنسب لك.",
                'body_en' => "Hello **{client_name}**,\n\nWe are following up regarding your inquiry with **MELK Real Estate** for **{preferred_city}**.\n\n{custom_note}\n\nReply directly to this email or message us on WhatsApp to choose your preferred time.",
                'cta_label_ar' => 'تأكيد الموعد عبر واتساب',
                'cta_label_en' => 'Confirm Time on WhatsApp',
                'cta_url_placeholder' => '{whatsapp_url}',
                'available_variables' => ['client_name', 'preferred_city', 'project_name', 'custom_note', 'whatsapp_url', 'support_phone'],
            ],
            'manual_onboarding_welcome' => [
                'name_ar' => 'ترحيب رسمي بعد الانضمام لمجموعة مِلك (يدوي)',
                'description_ar' => 'يُرسل للعميل عند تأكيد انضمامه للمشروع لترسيخ الثقة وتوضيح الخطوات القادمة.',
                'category' => 'manual',
                'audience' => 'client',
                'is_active' => true,
                'subject_ar' => 'مبروك انضمامك لمجتمع مِلك — {project_name}',
                'subject_en' => 'Welcome to the MELK Owners Community — {project_name}',
                'preheader_ar' => 'نشارك. نبني. نملك — خطوتك الأولى نحو بيتك بسعر التكلفة.',
                'preheader_en' => 'Share. Build. Own — Welcome aboard.',
                'body_ar' => "أستاذ **{client_name}**، ألف مبروك!\n\nيسعدنا ويشرفنا انضمامك الرسمي كشريك ومالك في **{project_name}** ضمن نموذج **مِلك** للتملك التشاركي بسعر التكلفة الحقيقي.\n\n{custom_note}\n\nسيوافيك فريقنا الهندسي والقانوني بتقارير دورية شفافة في كل مرحلة من مراحل التنفيذ.",
                'body_en' => "Congratulations **{client_name}**!\n\nWe are thrilled to welcome you as an official co-owner in **{project_name}** with **MELK**.\n\n{custom_note}\n\nOur engineering and legal teams will keep you informed with transparent updates at every construction milestone.",
                'cta_label_ar' => 'متابعة تفاصيل المشروع',
                'cta_label_en' => 'Track Project Details',
                'cta_url_placeholder' => '{project_url}',
                'available_variables' => ['client_name', 'project_name', 'project_url', 'custom_note', 'whatsapp_url'],
            ],
            'manual_custom_update' => [
                'name_ar' => 'رسالة مخصصة / تحديث طرح جديد (يدوي وحملات)',
                'description_ar' => 'قالب مرن لإرسال تحديثات المشاريع أو فتح طروحات جديدة لعميل واحد أو لمجموعة مستهدفة.',
                'category' => 'manual',
                'audience' => 'client',
                'is_active' => true,
                'subject_ar' => 'تحديث جديد من مِلك: {project_name}',
                'subject_en' => 'New Update from MELK: {project_name}',
                'preheader_ar' => 'فرصة جديدة للتملك العقاري بسعر التكلفة الحقيقي.',
                'preheader_en' => 'New build-at-cost co-ownership opportunity.',
                'body_ar' => "أستاذ **{client_name}**، تحية طيبة،\n\nنشاركك أحدث التطورات في **{project_name}** ضمن طروحات **مِلك** الحالية:\n\n{custom_note}\n\nللحصول على دراسة التكلفة التفصيلية أو حجز جلسة تعريفية، يسعدنا تواصلك معنا.",
                'body_en' => "Dear **{client_name}**,\n\nWe are excited to share the latest update on **{project_name}** from **MELK**:\n\n{custom_note}\n\nExplore full details or connect with our advisors below.",
                'cta_label_ar' => 'استعراض تفاصيل المشروع',
                'cta_label_en' => 'Explore Project Details',
                'cta_url_placeholder' => '{project_url}',
                'available_variables' => ['client_name', 'project_name', 'project_url', 'brochure_url', 'custom_note', 'whatsapp_url'],
            ],
            'owner_portal_welcome' => [
                'name_ar' => 'تفعيل حساب المالك في «بوابة الشفافية والملاك» (يدوي عند التعاقد)',
                'description_ar' => 'يُرسل للعميل بعد توقيع العقد والانضمام لاتحاد الملاك شاملاً رابط بوابة الملاك وبيانات الدخول المؤقتة.',
                'category' => 'manual',
                'audience' => 'client',
                'is_active' => true,
                'subject_ar' => 'أهلاً بك في بوابة ملاك مِلك — بيانات دخول حسابك ({union_name})',
                'subject_en' => 'Welcome to MELK Co-Owners Portal — Your Account Details ({union_name})',
                'preheader_ar' => 'تابع حساب مشروعك البنكي ومراحل البناء ودفعاتك لحظة بلحظة.',
                'preheader_en' => 'Track your project bank escrow, build stages, and personal payments 24/7.',
                'body_ar' => "أستاذ **{member_name}**، ألف مبروك انضمامك الرسمي كشريك ومالك في **{union_name}**!\n\nتم تفعيل حسابك الخاص داخل **بوابة ملاك مِلك للشفافية المباشرة**، حيث يمكنك متابعة:\n• كشف حسابك ودفعاتك الشخصية المرتبطة بكل مرحلة بناء.\n• الحساب البنكي المستقل للمشروع لحظة بلحظة (إجمالي الرصيد، المنصرف، والمتبقي).\n• صور وفيديوهات مراحل التنفيذ من أرض الموقع.\n• جروب اتحاد الملاك والمشاكل والحلول والتشاور الجماعي.\n\n**بيانات الدخول الخاصة بك:**\n• **البريد الإلكتروني / رقم الموبايل:** {login_identifier}\n• **كلمة المرور المؤقتة:** {temp_password}\n\nننصح بتغيير كلمة المرور فور تسجيل الدخول الأول من داخل البوابة.",
                'body_en' => "Congratulations **{member_name}** on officially joining **{union_name}** as a co-owner!\n\nYour private **MELK Co-Owners Transparency Portal** account is now active. Inside your portal you can monitor:\n• Your personal payment ledger & stage receipts.\n• The independent audited project bank account balance and disbursements.\n• Live construction stages with site photos and video walkthroughs.\n• Your Owners Union discussion & problem-solving board.\n\n**Your Login Credentials:**\n• **Email / Mobile:** {login_identifier}\n• **Temporary Password:** {temp_password}\n\nPlease update your password after your first sign-in.",
                'cta_label_ar' => 'الدخول إلى بوابة الملاك الآن',
                'cta_label_en' => 'Open Co-Owners Portal',
                'cta_url_placeholder' => '{portal_login_url}',
                'available_variables' => ['member_name', 'union_name', 'login_identifier', 'temp_password', 'portal_login_url'],
            ],
        ];
    }
}
