<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

/**
 * Single source of truth for MELK RBAC permissions, module groups, and system role defaults.
 */
final class RbacCatalog
{
    /**
     * All dashboard permissions grouped cleanly by executive module.
     *
     * @return array<string, array{title: string, description: string, permissions: array<string, array{label: string, hint: string}>}>
     */
    public static function permissionGroups(): array
    {
        return [
            'crm' => [
                'title' => 'لوحة المتابعة والمبيعات (CRM)',
                'description' => 'الوصول للوحة الرئيسية، إدارة العملاء المحتملين، وتصدير التقارير.',
                'permissions' => [
                    'dashboard.view' => [
                        'label' => 'عرض لوحة المتابعة والإشعارات',
                        'hint' => 'الدخول للوحة التحكم ومتابعة الإحصائيات وجرس الإشعارات اللحظية.',
                    ],
                    'leads.view' => [
                        'label' => 'عرض جميع العملاء المحتملين',
                        'hint' => 'الاطلاع على كل عملاء الفريق بالكامل في CRM.',
                    ],
                    'leads.view_own' => [
                        'label' => 'عرض ومتابعة عملائه فقط',
                        'hint' => 'مقيد بالعملاء المسندين للموظف فقط (حماية IDOR).',
                    ],
                    'leads.manage' => [
                        'label' => 'تعديل حالة العملاء وتوزيعهم',
                        'hint' => 'تحديث الحالة، الأولوية، الملاحظات، وإرسال الإيميلات للعملاء.',
                    ],
                    'leads.export' => [
                        'label' => 'تصدير بيانات العملاء (CSV)',
                        'hint' => 'تحميل ملفات Excel/CSV لقائمة العملاء المحتملين.',
                    ],
                    'leads.delete' => [
                        'label' => 'حذف سجلات العملاء',
                        'hint' => 'صلاحية حساسة لحذف عملاء من CRM.',
                    ],
                ],
            ],
            'portal' => [
                'title' => 'بوابة الملاك واتحادات المشاريع',
                'description' => 'إدارة اتحادات الملاك، الحسابات البنكية، المراحل، والمستندات وحظر/تفعيل حسابات الشركاء.',
                'permissions' => [
                    'portal.manage' => [
                        'label' => 'إدارة بوابة الملاك والاتحادات',
                        'hint' => 'التحكم الكامل في اتحادات المشاريع، الدفعات، الإيصالات، وحسابات الملاك.',
                    ],
                ],
            ],
            'projects' => [
                'title' => 'المشاريع وحاسبة التوفير',
                'description' => 'إضافة وتعديل المشاريع والوحدات والتحكم في معادلات حاسبة التوفير.',
                'permissions' => [
                    'projects.manage' => [
                        'label' => 'إدارة المشاريع والوحدات',
                        'hint' => 'إنشاء وتعديل المشاريع الحالية والسابقة والصور والبروشورات.',
                    ],
                    'calculator.manage' => [
                        'label' => 'إدارة حاسبة التوفير',
                        'hint' => 'تعديل نسب التوفير، الشرائح، والحدود المالية للحاسبة.',
                    ],
                ],
            ],
            'content' => [
                'title' => 'المحتوى والمدونة والتجارب (CMS)',
                'description' => 'التحكم في نصوص الموقع والمدونة وفيديوهات آراء العملاء والأسئلة الشائعة.',
                'permissions' => [
                    'content.manage' => [
                        'label' => 'تعديل محتوى الصفحات وبدائل السكن',
                        'hint' => 'إدارة نصوص الهيرو، السكاشن الديناميكية، وكاردات بدائل السكن.',
                    ],
                    'blog.manage' => [
                        'label' => 'إدارة المدونة والمقالات',
                        'hint' => 'كتابة ونشر وتعديل المقالات والتصنيفات.',
                    ],
                    'testimonials.manage' => [
                        'label' => 'إدارة آراء العملاء (الفيديو)',
                        'hint' => 'إضافة وتعديل فيديوهات تجارب الشركاء والعملاء.',
                    ],
                    'faqs.manage' => [
                        'label' => 'إدارة الأسئلة الشائعة',
                        'hint' => 'إضافة وترتيب وتعديل الأسئلة والإجابات.',
                    ],
                ],
            ],
            'growth' => [
                'title' => 'التسويق والـ SEO ومركز البريد',
                'description' => 'صلاحيات مستقلة لفريق التسويق، الـ SEO، وإدارة قوالب وإرسال البريد الإلكتروني.',
                'permissions' => [
                    'marketing.manage' => [
                        'label' => 'التحليلات والـ Pixels و Meta CAPI',
                        'hint' => 'عرض تحليلات الزوار وتعديل إعدادات البيكسلز واختبار Meta CAPI.',
                    ],
                    'seo.manage' => [
                        'label' => 'مركز SEO وخريطة الموقع والتحويلات',
                        'hint' => 'تعديل الميتا تاجز، Sitemap، Robots.txt، وتحويلات 301/410.',
                    ],
                    'emails.manage' => [
                        'label' => 'مركز البريد والقوالب والحملات',
                        'hint' => 'إعدادات SMTP الديناميكية، تعديل قوالب البريد، وإرسال الحملات.',
                    ],
                ],
            ],
            'governance' => [
                'title' => 'الإعدادات العامة والفريق والأمان',
                'description' => 'صلاحيات إدارية عليا للتحكم في هوية الموقع والفريق والأدوار وسجل النشاط.',
                'permissions' => [
                    'settings.manage' => [
                        'label' => 'إعدادات الهوية واللوجو والتواصل والحماية',
                        'hint' => 'تغيير اللوجو، أرقام التواصل، و Cloudflare Turnstile.',
                    ],
                    'users.manage' => [
                        'label' => 'إدارة الفريق والأدوار والصلاحيات',
                        'hint' => 'إضافة وتعديل الموظفين وتخصيص الأدوار ومصفوفة الصلاحيات.',
                    ],
                    'audit.view' => [
                        'label' => 'الاطلاع على سجل النشاط الأمني',
                        'hint' => 'مراجعة سجل الحركات والتعديلات (Audit Logs) غير القابل للتلاعب.',
                    ],
                ],
            ],
        ];
    }

    /** @return array<int, string> */
    public static function allPermissionNames(): array
    {
        $names = [];
        foreach (self::permissionGroups() as $group) {
            foreach (array_keys($group['permissions']) as $name) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * Default seeded system roles (used ONLY when creating a role for the very first time,
     * never overwriting Super Admin customizations during future deploys).
     *
     * @return array<string, array{label_ar: string, description_ar: string, hierarchy_level: int, permissions: array<int, string>}>
     */
    public static function systemRoleDefaults(): array
    {
        return [
            'super_admin' => [
                'label_ar' => 'المدير العام (Super Admin)',
                'description_ar' => 'صلاحيات كاملة ومحمية على جميع وحدات النظام وإدارة الأدوار.',
                'hierarchy_level' => 100,
                'permissions' => self::allPermissionNames(),
            ],
            'sales_manager' => [
                'label_ar' => 'مدير المبيعات',
                'description_ar' => 'إدارة كل العملاء المحتملين وتصدير البيانات ومتابعة المشاريع وبوابة الملاك.',
                'hierarchy_level' => 70,
                'permissions' => [
                    'dashboard.view',
                    'leads.view',
                    'leads.view_own',
                    'leads.manage',
                    'leads.export',
                    'projects.manage',
                    'portal.manage',
                ],
            ],
            'content_editor' => [
                'label_ar' => 'محرر محتوى ومشاريع',
                'description_ar' => 'إدارة محتوى الصفحات والمدونة والمشاريع وآراء العملاء والأسئلة الشائعة.',
                'hierarchy_level' => 50,
                'permissions' => [
                    'dashboard.view',
                    'projects.manage',
                    'testimonials.manage',
                    'faqs.manage',
                    'blog.manage',
                    'content.manage',
                    'seo.manage',
                ],
            ],
            'sales_agent' => [
                'label_ar' => 'مسؤول مبيعات',
                'description_ar' => 'متابعة العملاء المحتملين المسندين له فقط عبر CRM.',
                'hierarchy_level' => 30,
                'permissions' => [
                    'dashboard.view',
                    'leads.view_own',
                ],
            ],
        ];
    }

    /**
     * Dynamic role labels map (DB label_ar first, graceful fallback to system defaults).
     *
     * @return array<string, string>
     */
    public static function roleLabels(): array
    {
        $labels = [];
        foreach (self::systemRoleDefaults() as $name => $meta) {
            $labels[$name] = $meta['label_ar'];
        }

        try {
            if (Schema::hasTable('roles')) {
                $hasLabelCol = Schema::hasColumn('roles', 'label_ar');
                $roles = Role::query()->where('guard_name', 'web')->get();
                foreach ($roles as $role) {
                    $dbLabel = $hasLabelCol ? trim((string) ($role->label_ar ?? '')) : '';
                    $labels[$role->name] = $dbLabel !== '' ? $dbLabel : ($labels[$role->name] ?? $role->name);
                }
            }
        } catch (\Throwable) {
            // Safe fallback before migrations
        }

        return $labels;
    }

    public static function labelForRole(?string $roleName): string
    {
        if (! $roleName) {
            return 'عضو فريق';
        }

        return self::roleLabels()[$roleName] ?? $roleName;
    }
}
