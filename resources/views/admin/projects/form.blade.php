@extends('admin.layouts.admin')

@php $isEdit = $project->exists; @endphp
@section('title', $isEdit ? 'تعديل مشروع' : 'مشروع جديد')
@section('page_title', $isEdit ? 'تعديل المشروع: ' . $project->getTranslation('title', 'ar') : 'إضافة مشروع جديد')

@section('header_actions')
    <a href="{{ route('admin.projects.index') }}" class="px-4 py-2 rounded-xl bg-melk-cream text-melk-ink text-xs font-bold">رجوع للمشاريع</a>
@endsection

@section('content')
<div
    x-data="melkProjectSlugForm({
        titleAr: @js((string) old('title_ar', $project->getTranslation('title', 'ar', false))),
        titleEn: @js((string) old('title_en', $project->getTranslation('title', 'en', false))),
        slug: @js((string) old('slug', $project->slug ?? '')),
        isEdit: {{ $isEdit ? 'true' : 'false' }},
    })"
    class="space-y-6"
>
    <form method="POST" action="{{ $isEdit ? route('admin.projects.update', $project->id) : route('admin.projects.store') }}" enctype="multipart/form-data" class="rounded-2xl bg-white p-6 border border-melk-sand/90 shadow-xs space-y-6">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-melk-cream pb-4">
            <h2 class="text-base font-black text-melk-emerald">البيانات الأساسية للمشروع</h2>
            <div class="inline-flex p-1 rounded-xl bg-melk-cream gap-1">
                <button type="button" @click="langTab = 'ar'" class="px-3.5 py-1.5 rounded-lg text-xs font-extrabold cursor-pointer" :class="langTab === 'ar' ? 'bg-melk-emerald text-white' : 'text-melk-ink'">المحتوى العربي</button>
                <button type="button" @click="langTab = 'en'" class="px-3.5 py-1.5 rounded-lg text-xs font-extrabold cursor-pointer" :class="langTab === 'en' ? 'bg-melk-emerald text-white' : 'text-melk-ink'">English Content</button>
            </div>
        </div>

        {{-- Structural Fields --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-extrabold mb-1.5">تصنيف المشروع *</label>
                <select name="type" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm font-bold">
                    @foreach(\App\Enums\ProjectType::cases() as $t)
                        <option value="{{ $t->value }}" @selected(old('type', $project->type?->value) === $t->value)>{{ $t->label('ar') }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-extrabold mb-1.5">حالة النشر *</label>
                <select name="status" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm font-bold">
                    @foreach(\App\Enums\ProjectStatus::cases() as $s)
                        <option value="{{ $s->value }}" @selected(old('status', $project->status?->value) === $s->value)>{{ $s->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-extrabold mb-1.5">كود العمارة (مثال: B2-31)</label>
                <input type="text" name="code" value="{{ old('code', $project->code) }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
            </div>
            <div>
                <div class="flex items-center justify-between gap-1 mb-1.5">
                    <label class="text-xs font-extrabold">الرابط (Slug تلقائي)</label>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="generateFrom('ar')" class="px-1.5 py-0.5 rounded bg-melk-sage text-melk-emerald text-[10px] font-extrabold cursor-pointer">AR</button>
                        <button type="button" @click="generateFrom('en')" class="px-1.5 py-0.5 rounded bg-melk-cream text-melk-ink text-[10px] font-extrabold cursor-pointer">EN</button>
                    </div>
                </div>
                <input type="text" name="slug" x-model="slug" @input="slugManual = true" placeholder="يتولّد تلقائياً من العنوان" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                @if($isEdit)
                    <input type="hidden" name="create_redirect_on_slug_change" value="0">
                    <label class="mt-1 inline-flex items-center gap-1.5 text-[10px] font-bold text-melk-emerald cursor-pointer">
                        <input type="checkbox" name="create_redirect_on_slug_change" value="1" checked class="rounded border-melk-sand">
                        <span>تحويل 301 تلقائي عند التغيير</span>
                    </label>
                @endif
            </div>
        </div>

        {{-- Arabic Content Fields --}}
        <div x-show="langTab === 'ar'" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-extrabold mb-1.5">اسم المشروع (عربي) *</label>
                    <input type="text" name="title_ar" required x-model="titleAr" @input="onTitleInput('ar')" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                </div>
                <div>
                    <label class="block text-xs font-extrabold mb-1.5">شارة المبادرة (عربي)</label>
                    <input type="text" name="initiative_badge_ar" value="{{ old('initiative_badge_ar', $project->getTranslation('initiative_badge', 'ar', false)) }}" placeholder="مبادرة شقة بسعر التكلفة" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-extrabold mb-1.5">وصف مختصر (عربي)</label>
                <textarea name="subtitle_ar" rows="2" class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">{{ old('subtitle_ar', $project->getTranslation('subtitle', 'ar', false)) }}</textarea>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div><label class="block text-xs font-extrabold mb-1.5">المدينة (عربي)</label><input type="text" name="city_ar" value="{{ old('city_ar', $project->getTranslation('city', 'ar', false)) }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1.5">الحي / المنطقة (عربي)</label><input type="text" name="district_ar" value="{{ old('district_ar', $project->getTranslation('district', 'ar', false)) }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1.5">العنوان التفصيلي (عربي)</label><input type="text" name="address_ar" value="{{ old('address_ar', $project->getTranslation('address', 'ar', false)) }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="block text-xs font-extrabold mb-1.5">تفاصيل العمارة (عربي)</label><textarea name="building_summary_ar" rows="3" class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">{{ old('building_summary_ar', $project->getTranslation('building_summary', 'ar', false)) }}</textarea></div>
                <div><label class="block text-xs font-extrabold mb-1.5">تفاصيل الشقق والوحدات (عربي)</label><textarea name="apartments_summary_ar" rows="3" class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">{{ old('apartments_summary_ar', $project->getTranslation('apartments_summary', 'ar', false)) }}</textarea></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="block text-xs font-extrabold mb-1.5">عنوان المرحلة الحالية (عربي)</label><input type="text" name="current_stage_title_ar" value="{{ old('current_stage_title_ar', $project->getTranslation('current_stage_title', 'ar', false)) }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1.5">فترة التنفيذ (للمشاريع السابقة، مثال: 2021–2024)</label><input type="text" name="completion_period_ar" value="{{ old('completion_period_ar', $project->getTranslation('completion_period_label', 'ar', false)) }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            </div>
            <div><label class="block text-xs font-extrabold mb-1.5">وصف المرحلة الحالية (عربي)</label><textarea name="current_stage_description_ar" rows="2" class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">{{ old('current_stage_description_ar', $project->getTranslation('current_stage_description', 'ar', false)) }}</textarea></div>
        </div>

        {{-- English Content Fields --}}
        <div x-show="langTab === 'en'" x-cloak dir="ltr" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="block text-xs font-extrabold mb-1.5">Project Title (English)</label><input type="text" name="title_en" x-model="titleEn" @input="onTitleInput('en')" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1.5">Initiative Badge (English)</label><input type="text" name="initiative_badge_en" value="{{ old('initiative_badge_en', $project->getTranslation('initiative_badge', 'en', false)) }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            </div>
            <div><label class="block text-xs font-extrabold mb-1.5">Subtitle (English)</label><textarea name="subtitle_en" rows="2" class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">{{ old('subtitle_en', $project->getTranslation('subtitle', 'en', false)) }}</textarea></div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div><label class="block text-xs font-extrabold mb-1.5">City (EN)</label><input type="text" name="city_en" value="{{ old('city_en', $project->getTranslation('city', 'en', false)) }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1.5">District (EN)</label><input type="text" name="district_en" value="{{ old('district_en', $project->getTranslation('district', 'en', false)) }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1.5">Address (EN)</label><input type="text" name="address_en" value="{{ old('address_en', $project->getTranslation('address', 'en', false)) }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="block text-xs font-extrabold mb-1.5">Building Summary (EN)</label><textarea name="building_summary_en" rows="3" class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">{{ old('building_summary_en', $project->getTranslation('building_summary', 'en', false)) }}</textarea></div>
                <div><label class="block text-xs font-extrabold mb-1.5">Apartments Summary (EN)</label><textarea name="apartments_summary_en" rows="3" class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">{{ old('apartments_summary_en', $project->getTranslation('apartments_summary', 'en', false)) }}</textarea></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="block text-xs font-extrabold mb-1.5">Current Stage Title (EN)</label><input type="text" name="current_stage_title_en" value="{{ old('current_stage_title_en', $project->getTranslation('current_stage_title', 'en', false)) }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1.5">Completion Period (EN)</label><input type="text" name="completion_period_en" value="{{ old('completion_period_en', $project->getTranslation('completion_period_label', 'en', false)) }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            </div>
            <div><label class="block text-xs font-extrabold mb-1.5">Current Stage Description (EN)</label><textarea name="current_stage_description_en" rows="2" class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">{{ old('current_stage_description_en', $project->getTranslation('current_stage_description', 'en', false)) }}</textarea></div>
        </div>

        {{-- Numbers, Progress, Video, Map & Files --}}
        <div class="pt-4 border-t border-melk-cream grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div><label class="block text-xs font-extrabold mb-1.5">نسبة الإنجاز (%)</label><input type="number" min="0" max="100" name="completion_percentage" value="{{ old('completion_percentage', $project->completion_percentage) }}" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm font-black"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">أصغر مساحة (م²)</label><input type="number" name="starting_area_sqm" value="{{ old('starting_area_sqm', $project->starting_area_sqm) }}" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">أكبر مساحة (م²)</label><input type="number" name="max_area_sqm" value="{{ old('max_area_sqm', $project->max_area_sqm) }}" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">إجمالي الوحدات</label><input type="number" name="total_units" value="{{ old('total_units', $project->total_units) }}" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">الوحدات المتاحة</label><input type="number" name="available_units" value="{{ old('available_units', $project->available_units) }}" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div><label class="block text-xs font-extrabold mb-1.5">تاريخ التسليم المتوقع</label><input type="date" name="expected_delivery_date" value="{{ old('expected_delivery_date', $project->expected_delivery_date?->format('Y-m-d')) }}" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">رابط فيديو YouTube (اختياري)</label><input type="url" dir="ltr" name="youtube_url" value="{{ old('youtube_url', $project->youtube_url) }}" placeholder="https://www.youtube.com/watch?v=..." class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm text-start"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">رابط الموقع على خرائط جوجل</label><input type="url" dir="ltr" name="map_link_url" value="{{ old('map_link_url', $project->map_link_url) }}" placeholder="https://maps.google.com/..." class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm text-start"></div>
        </div>

        <div>
            <label class="block text-xs font-extrabold mb-1.5">رابط تضمين الخريطة (Google Maps Embed URL)</label>
            <input type="text" dir="ltr" name="map_embed_url" value="{{ old('map_embed_url', $project->map_embed_url) }}" placeholder="https://www.google.com/maps/embed?pb=..." class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm text-start">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="p-4 rounded-xl bg-melk-alabaster border border-melk-sand">
                <label class="block text-xs font-extrabold mb-2">الصورة الرئيسية للمشروع (JPG/PNG/WebP — تحوّل تلقائياً لـ WebP)</label>
                <input type="file" name="cover_image_file" accept="image/jpeg,image/png,image/webp" class="text-xs">
                @if($project->coverUrl())
                    <img src="{{ $project->coverUrl() }}" alt="" class="mt-3 h-24 rounded-xl object-cover border border-melk-sand">
                @endif
            </div>
            <div class="p-4 rounded-xl bg-melk-alabaster border border-melk-sand">
                <label class="block text-xs font-extrabold mb-2">ملف البروشور (PDF فقط)</label>
                <input type="file" name="brochure_file" accept="application/pdf" class="text-xs">
                @if($project->hasBrochure())
                    <p class="mt-2 text-xs font-bold text-melk-emerald">✓ يوجد ملف بروشور مرفوع حالياً ({{ $project->brochure_downloads_count }} تحميل)</p>
                @endif
            </div>
        </div>

        {{-- Enterprise Per-Project SEO Panel --}}
        <x-admin.seo-panel
            :model="$project"
            url-prefix="/projects/"
            :default-title-ar="$project->getTranslation('title', 'ar', false)"
            :default-title-en="$project->getTranslation('title', 'en', false)"
        />

        <div class="flex flex-wrap items-center justify-between gap-4 pt-4 border-t border-melk-cream">
            <label class="inline-flex items-center gap-2 text-sm font-bold cursor-pointer">
                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $project->is_featured)) class="rounded border-melk-sand text-melk-emerald">
                <span>إظهار المشروع في الصفحة الرئيسية</span>
            </label>
            <button type="submit" class="min-h-[46px] px-8 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark cursor-pointer">
                {{ $isEdit ? 'حفظ تعديلات المشروع' : 'إنشاء المشروع' }}
            </button>
        </div>
    </form>

    @if($isEdit)
        {{-- Gallery & Floor Plans Manager --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-4">
                <h3 class="text-base font-black text-melk-emerald">معرض الصور والمخططات الهندسية</h3>
                <form method="POST" action="{{ route('admin.projects.media.store', $project->id) }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 rounded-xl bg-melk-alabaster">
                    @csrf
                    <select name="collection" class="min-h-[40px] px-3 rounded-xl border border-melk-sand bg-white text-xs font-bold">
                        <option value="gallery">صور العمارة والموقع</option>
                        <option value="floor_plan">مخطط هندسي / تقسيم شقة</option>
                    </select>
                    <input type="file" name="image" required accept="image/jpeg,image/png,image/webp" class="text-xs self-center">
                    <input type="text" name="caption_ar" placeholder="وصف الصورة (عربي)" class="min-h-[40px] px-3 rounded-xl border border-melk-sand bg-white text-xs">
                    <button type="submit" class="min-h-[40px] rounded-xl bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">رفع الصورة</button>
                </form>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($project->gallery->merge($project->floorPlans) as $m)
                        <div class="rounded-xl overflow-hidden border border-melk-sand bg-melk-alabaster relative group">
                            <img src="{{ $m->url() }}" alt="" class="w-full h-24 object-cover">
                            <div class="p-2 flex items-center justify-between gap-1 text-[10px]">
                                <span class="font-bold text-melk-emerald">{{ $m->collection === 'floor_plan' ? 'مخطط' : 'معرض' }}</span>
                                <form method="POST" action="{{ route('admin.projects.media.destroy', [$project->id, $m->id]) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-600 font-extrabold cursor-pointer">حذف</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Units & Milestones --}}
            <div class="space-y-6">
                <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-4">
                    <h3 class="text-base font-black text-melk-emerald">نماذج الشقق والوحدات</h3>
                    <form method="POST" action="{{ route('admin.projects.units.store', $project->id) }}" class="grid grid-cols-2 gap-2.5 p-4 rounded-xl bg-melk-alabaster">
                        @csrf
                        <input type="text" name="label_ar" required placeholder="اسم النموذج (مثال: متكرر 155م)" class="col-span-2 min-h-[38px] px-3 rounded-lg border border-melk-sand bg-white text-xs">
                        <input type="number" name="area_sqm" placeholder="المساحة م²" class="min-h-[38px] px-3 rounded-lg border border-melk-sand bg-white text-xs">
                        <select name="availability_status" class="min-h-[38px] px-2 rounded-lg border border-melk-sand bg-white text-xs font-bold">
                            @foreach(\App\Enums\UnitAvailability::cases() as $av)
                                <option value="{{ $av->value }}">{{ $av->label('ar') }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="specs_ar" placeholder="مواصفات مختصرة" class="col-span-2 min-h-[38px] px-3 rounded-lg border border-melk-sand bg-white text-xs">
                        <button type="submit" class="col-span-2 min-h-[38px] rounded-lg bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">+ إضافة وحدة</button>
                    </form>
                    <div class="space-y-2">
                        @foreach($project->units as $u)
                            <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-melk-cream/60 text-xs">
                                <div>
                                    <p class="font-extrabold text-melk-ink">{{ $u->getTranslation('label', 'ar') }} ({{ $u->area_sqm }} م²)</p>
                                    <p class="text-melk-muted">{{ $u->availability_status->label('ar') }}</p>
                                </div>
                                <form method="POST" action="{{ route('admin.projects.units.destroy', [$project->id, $u->id]) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-600 font-extrabold cursor-pointer">حذف</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-4">
                    <h3 class="text-base font-black text-melk-emerald">تحديثات مراحل التنفيذ</h3>
                    <form method="POST" action="{{ route('admin.projects.updates.store', $project->id) }}" class="grid grid-cols-2 gap-2.5 p-4 rounded-xl bg-melk-alabaster">
                        @csrf
                        <input type="text" name="title_ar" required placeholder="عنوان المرحلة (مثال: صب الأساسات)" class="col-span-2 min-h-[38px] px-3 rounded-lg border border-melk-sand bg-white text-xs">
                        <input type="number" name="progress_percentage" min="0" max="100" required placeholder="النسبة %" class="min-h-[38px] px-3 rounded-lg border border-melk-sand bg-white text-xs">
                        <input type="date" name="milestone_date" class="min-h-[38px] px-3 rounded-lg border border-melk-sand bg-white text-xs">
                        <button type="submit" class="col-span-2 min-h-[38px] rounded-lg bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">+ إضافة تحديث</button>
                    </form>
                    @foreach($project->updates as $upd)
                        <div class="flex items-center justify-between p-3 rounded-xl bg-melk-cream/60 text-xs">
                            <span><strong>{{ $upd->progress_percentage }}%</strong> — {{ $upd->getTranslation('title', 'ar') }}</span>
                            <form method="POST" action="{{ route('admin.projects.updates.destroy', [$project->id, $upd->id]) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-rose-600 font-extrabold cursor-pointer">حذف</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>

@push('scripts')
<script>
    function melkProjectSlugify(text) {
        return String(text || '')
            .trim()
            .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
            .toLowerCase()
            .replace(/[^\u0600-\u06FFa-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 140)
            .replace(/-+$/g, '');
    }

    function melkProjectSlugForm(initial) {
        return {
            langTab: 'ar',
            titleAr: initial.titleAr || '',
            titleEn: initial.titleEn || '',
            slug: initial.slug || '',
            slugManual: Boolean(initial.isEdit && initial.slug),
            onTitleInput(sourceLang) {
                if (this.slugManual) return;
                if (sourceLang === 'en' && this.titleEn.trim() !== '') {
                    this.slug = melkProjectSlugify(this.titleEn);
                } else if (sourceLang === 'ar' && this.titleEn.trim() === '') {
                    this.slug = melkProjectSlugify(this.titleAr);
                }
            },
            generateFrom(lang) {
                const src = lang === 'en' ? (this.titleEn || this.titleAr) : (this.titleAr || this.titleEn);
                this.slug = melkProjectSlugify(src);
                this.slugManual = false;
            },
        };
    }
</script>
@endpush
@endsection
