@extends('admin.layouts.admin')

@php $isEdit = $post->exists; @endphp
@section('title', $isEdit ? 'تعديل مقال' : 'مقال جديد')
@section('page_title', $isEdit ? 'تعديل المقال' : 'إضافة مقال جديد')

@section('header_actions')
    <a href="{{ route('admin.blog.index') }}" class="px-4 py-2 rounded-xl bg-melk-cream text-melk-ink text-xs font-bold">رجوع للمدونة</a>
@endsection

@section('content')
<form
    id="melk-blog-form"
    x-data="melkSlugForm({
        titleAr: @js((string) old('title_ar', $post->getTranslation('title', 'ar', false))),
        titleEn: @js((string) old('title_en', $post->getTranslation('title', 'en', false))),
        slug: @js((string) old('slug', $post->slug ?? '')),
        readingTime: {{ (int) old('reading_time_minutes', $post->reading_time_minutes ?: 4) }},
        isEdit: {{ $isEdit ? 'true' : 'false' }},
    })"
    x-init="initEditors()"
    @submit="syncAllEditors($event)"
    method="POST"
    action="{{ $isEdit ? route('admin.blog.update', $post->id) : route('admin.blog.store') }}"
    enctype="multipart/form-data"
    class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-6"
>
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-melk-cream pb-5">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 flex-1">
            <div>
                <label class="block text-[11px] font-extrabold text-melk-muted mb-1">تصنيف المقال</label>
                <select name="category_id" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                    <option value="">بدون تصنيف</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected(old('category_id', $post->category_id) == $c->id)>{{ $c->getTranslation('name', 'ar') }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-extrabold text-melk-muted mb-1">حالة النشر</label>
                <select name="status" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                    @foreach(\App\Enums\BlogPostStatus::cases() as $s)
                        <option value="{{ $s->value }}" @selected(old('status', $post->status?->value) === $s->value)>{{ $s->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <div class="flex items-center justify-between gap-1.5 mb-1">
                    <label for="reading-time-input" class="text-[11px] font-extrabold text-melk-emerald">مدة القراءة (بالدقائق) *</label>
                    <button type="button" @click="autoEstimateReadingTime()" class="px-2 py-0.5 rounded-md bg-melk-sage text-melk-emerald text-[10px] font-extrabold hover:bg-melk-pistachio transition cursor-pointer">
                        حساب تلقائي
                    </button>
                </div>
                <div class="relative">
                    <input
                        id="reading-time-input"
                        type="number"
                        min="1"
                        max="60"
                        required
                        name="reading_time_minutes"
                        x-model.number="readingTime"
                        class="w-full min-h-[42px] pe-14 ps-3 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-xs font-black tabular-nums"
                    >
                    <span class="pointer-events-none absolute inset-y-0 end-3 flex items-center text-[11px] font-bold text-melk-muted">دقيقة</span>
                </div>
            </div>
        </div>
        <div class="inline-flex p-1 rounded-xl bg-melk-cream gap-1">
            <button type="button" @click="langTab = 'ar'" class="px-3.5 py-1.5 rounded-lg text-xs font-extrabold cursor-pointer" :class="langTab === 'ar' ? 'bg-melk-emerald text-white' : 'text-melk-ink'">عربي</button>
            <button type="button" @click="langTab = 'en'" class="px-3.5 py-1.5 rounded-lg text-xs font-extrabold cursor-pointer" :class="langTab === 'en' ? 'bg-melk-emerald text-white' : 'text-melk-ink'">English</button>
        </div>
    </div>

    <div x-show="langTab === 'ar'" class="space-y-4">
        <div>
            <label class="block text-xs font-extrabold mb-1.5">عنوان المقال (عربي) *</label>
            <input type="text" name="title_ar" required x-model="titleAr" @input="onTitleInput('ar')" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
        </div>
        <div><label class="block text-xs font-extrabold mb-1.5">مقتطف مختصر (عربي)</label><textarea name="excerpt_ar" rows="2" class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">{{ old('excerpt_ar', $post->getTranslation('excerpt', 'ar', false)) }}</textarea></div>
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                <label class="text-xs font-extrabold text-melk-ink">محتوى المقال (عربي — محرر ذكي متزامن تلقائياً مع الموقع) *</label>
                <span class="px-2.5 py-0.5 rounded-full bg-melk-sage/75 text-melk-emerald text-[11px] font-extrabold tabular-nums">
                    <span x-text="wordCountAr"></span> كلمة
                </span>
            </div>
            <div class="melk-quill-wrap" data-dir="rtl">
                <div id="quill-editor-ar"></div>
            </div>
            <textarea id="content-ar-input" name="content_ar" class="hidden">{{ old('content_ar', $post->getTranslation('content', 'ar', false)) }}</textarea>
        </div>
    </div>

    <div x-show="langTab === 'en'" x-cloak dir="ltr" class="space-y-4">
        <div>
            <label class="block text-xs font-extrabold mb-1.5">Article Title (EN)</label>
            <input type="text" name="title_en" x-model="titleEn" @input="onTitleInput('en')" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
        </div>
        <div><label class="block text-xs font-extrabold mb-1.5">Excerpt (EN)</label><textarea name="excerpt_en" rows="2" class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">{{ old('excerpt_en', $post->getTranslation('excerpt', 'en', false)) }}</textarea></div>
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                <label class="text-xs font-extrabold text-melk-ink">Article Content (EN — Smart Rich Editor)</label>
                <span class="px-2.5 py-0.5 rounded-full bg-melk-sage/75 text-melk-emerald text-[11px] font-extrabold tabular-nums">
                    <span x-text="wordCountEn"></span> words
                </span>
            </div>
            <div class="melk-quill-wrap" data-dir="ltr">
                <div id="quill-editor-en"></div>
            </div>
            <textarea id="content-en-input" name="content_en" class="hidden">{{ old('content_en', $post->getTranslation('content', 'en', false)) }}</textarea>
        </div>
    </div>

    {{-- Automated Bilingual Slug + Publish Date + Featured Image --}}
    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 pt-4 border-t border-melk-cream">
        <div class="md:col-span-6 space-y-1.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="text-xs font-extrabold">الرابط المختصر التلقائي (Slug — يدعم العربي والإنجليزي)</label>
                <div class="flex items-center gap-1.5">
                    <button type="button" @click="generateFrom('ar')" class="px-2 py-0.5 rounded-md bg-melk-sage text-melk-emerald text-[10px] font-extrabold hover:bg-melk-pistachio cursor-pointer">توليد من العربي</button>
                    <button type="button" @click="generateFrom('en')" class="px-2 py-0.5 rounded-md bg-melk-cream text-melk-ink text-[10px] font-extrabold hover:bg-melk-sand cursor-pointer">توليد من EN</button>
                </div>
            </div>
            <input
                type="text"
                name="slug"
                x-model="slug"
                @input="slugManual = true"
                placeholder="يتولّد تلقائياً بمجرد كتابة عنوان المقال..."
                class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-semibold"
            >
            @if($isEdit)
                <input type="hidden" name="create_redirect_on_slug_change" value="0">
                <label class="inline-flex items-center gap-2 text-[11px] font-bold text-melk-emerald cursor-pointer">
                    <input type="checkbox" name="create_redirect_on_slug_change" value="1" checked class="rounded border-melk-sand text-melk-emerald">
                    <span>إنشاء تحويل 301 تلقائي عند تغيير الرابط (لحماية أرشفة جوجل ومنع 404)</span>
                </label>
            @else
                <p class="text-[11px] text-melk-muted">يتحدّث تلقائياً أثناء كتابة العنوان بالعربي أو الإنجليزي، ويمكنك تعديله يدوياً في أي وقت.</p>
            @endif
        </div>
        <div class="md:col-span-3">
            <label class="block text-xs font-extrabold mb-1.5">تاريخ النشر</label>
            <input type="datetime-local" name="published_at" value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
        </div>
        <div class="md:col-span-3">
            <label class="block text-xs font-extrabold mb-1.5">صورة الغلاف</label>
            <input type="file" name="featured_image_file" accept="image/jpeg,image/png,image/webp" class="text-xs">
            @if($post->imageUrl())
                <img src="{{ $post->imageUrl() }}" alt="" class="mt-2 h-14 rounded-lg object-cover border border-melk-sand">
            @endif
        </div>
    </div>

    {{-- Enterprise Per-Article SEO Panel (Meta Title, Meta Description, Keywords, OG, Robots, Canonical, JSON-LD, Live Google SERP Preview) --}}
    <x-admin.seo-panel
        :model="$post"
        url-prefix="/blog/"
        :default-title-ar="$post->getTranslation('title', 'ar', false)"
        :default-title-en="$post->getTranslation('title', 'en', false)"
    />

    <button type="submit" class="min-h-[46px] px-8 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark cursor-pointer">حفظ المقال وإعدادات SEO</button>
</form>

@push('scripts')
<script>
    function melkSlugify(text) {
        return String(text || '')
            .trim()
            .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
            .toLowerCase()
            .replace(/[^\u0600-\u06FFa-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 140)
            .replace(/-+$/g, '');
    }

    function melkSlugForm(initial) {
        return {
            langTab: 'ar',
            titleAr: initial.titleAr || '',
            titleEn: initial.titleEn || '',
            slug: initial.slug || '',
            readingTime: Number(initial.readingTime || 4),
            slugManual: Boolean(initial.isEdit && initial.slug),
            wordCountAr: 0,
            wordCountEn: 0,
            quillAr: null,
            quillEn: null,

            initEditors() {
                this.$nextTick(() => {
                    if (!window.Quill) return;

                    const toolbarOptions = [
                        [{ header: [2, 3, 4, false] }],
                        ['bold', 'italic', 'underline', 'strike'],
                        [{ list: 'ordered' }, { list: 'bullet' }],
                        ['blockquote', 'link'],
                        [{ align: [] }],
                        ['clean'],
                    ];

                    const mountEditor = (selector, inputId, placeholder, isRtl, countProp) => {
                        const host = document.querySelector(selector);
                        const input = document.getElementById(inputId);
                        if (!host || !input || host.dataset.quillMounted === '1') return null;
                        host.dataset.quillMounted = '1';

                        const q = new window.Quill(host, {
                            theme: 'snow',
                            placeholder,
                            modules: { toolbar: toolbarOptions },
                        });

                        if (isRtl) {
                            q.format('direction', 'rtl');
                            q.format('align', 'right');
                        }

                        if (input.value && input.value.trim() !== '') {
                            q.clipboard.dangerouslyPasteHTML(input.value);
                        }

                        const sync = () => {
                            input.value = window.melkNormalizeQuillHtml
                                ? window.melkNormalizeQuillHtml(q.root.innerHTML)
                                : q.root.innerHTML;
                            const txt = q.getText().trim();
                            this[countProp] = txt ? txt.split(/\s+/).length : 0;
                        };

                        q.on('text-change', sync);
                        sync();
                        return q;
                    };

                    this.quillAr = mountEditor('#quill-editor-ar', 'content-ar-input', 'ابدأ بكتابة محتوى المقال هنا... يمكنك تنسيق العناوين والقوائم والاقتباسات بسهولة بدون أي كود HTML.', true, 'wordCountAr');
                    this.quillEn = mountEditor('#quill-editor-en', 'content-en-input', 'Start writing the English article content here...', false, 'wordCountEn');
                });
            },

            syncAllEditors(event) {
                const arInput = document.getElementById('content-ar-input');
                const enInput = document.getElementById('content-en-input');

                if (this.quillAr && arInput) {
                    arInput.value = window.melkNormalizeQuillHtml(this.quillAr.root.innerHTML);
                }
                if (this.quillEn && enInput) {
                    enInput.value = window.melkNormalizeQuillHtml(this.quillEn.root.innerHTML);
                }

                if (arInput && arInput.value.trim() === '') {
                    event.preventDefault();
                    this.langTab = 'ar';
                    if (window.MelkSwal) {
                        window.MelkSwal.error('محتوى المقال مطلوب', 'يرجى كتابة محتوى المقال باللغة العربية قبل الحفظ.');
                    }
                }
            },

            autoEstimateReadingTime() {
                const words = (this.langTab === 'en' && this.wordCountEn > 0) ? this.wordCountEn : this.wordCountAr;
                this.readingTime = Math.min(60, Math.max(1, Math.ceil(words / 180)));
            },
            onTitleInput(sourceLang) {
                if (this.slugManual) return;
                if (sourceLang === 'en' && this.titleEn.trim() !== '') {
                    this.slug = melkSlugify(this.titleEn);
                } else if (sourceLang === 'ar' && this.titleEn.trim() === '') {
                    this.slug = melkSlugify(this.titleAr);
                }
            },
            generateFrom(lang) {
                const src = lang === 'en' ? (this.titleEn || this.titleAr) : (this.titleAr || this.titleEn);
                this.slug = melkSlugify(src);
                this.slugManual = false;
            },
        };
    }
</script>
@endpush
@endsection
