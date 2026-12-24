<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class FaqController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $faqs = Faq::query()
            ->when($search !== '', static function ($q) use ($search): void {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
                $q->where(static function ($inner) use ($like): void {
                    $inner->where('question', 'like', $like)
                        ->orWhere('answer', 'like', $like);
                });
            })
            ->when(in_array($status, ['active', 'inactive'], true), static fn ($q) => $q->where('is_active', $status === 'active'))
            ->ordered()
            ->get();

        return view('admin.faqs.index', [
            'faqs' => $faqs,
            'filters' => $request->only(['q', 'status']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateFaq($request);
        $faq = Faq::query()->create($data);
        $this->audit->record('faq.created', $faq);

        return back()->with('success', 'تمت إضافة السؤال بنجاح.');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $faq->update($this->validateFaq($request));
        $this->audit->record('faq.updated', $faq);

        return back()->with('success', 'تم تحديث السؤال بنجاح.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $this->audit->record('faq.deleted', $faq);
        $faq->delete();

        return back()->with('success', 'تم حذف السؤال بنجاح.');
    }

    /** @return array<string, mixed> */
    private function validateFaq(Request $request): array
    {
        $v = $request->validate([
            'category_ar' => ['nullable', 'string', 'max:100'],
            'category_en' => ['nullable', 'string', 'max:100'],
            'question_ar' => ['required', 'string', 'max:300'],
            'question_en' => ['nullable', 'string', 'max:300'],
            'answer_ar' => ['required', 'string', 'max:2500'],
            'answer_en' => ['nullable', 'string', 'max:2500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        return [
            'category' => ['ar' => (string) ($v['category_ar'] ?? ''), 'en' => (string) ($v['category_en'] ?? '')],
            'question' => ['ar' => $v['question_ar'], 'en' => (string) (! empty($v['question_en']) ? $v['question_en'] : $v['question_ar'])],
            'answer' => ['ar' => $v['answer_ar'], 'en' => (string) (! empty($v['answer_en']) ? $v['answer_en'] : $v['answer_ar'])],
            'sort_order' => (int) ($v['sort_order'] ?? 0),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ];
    }
}
