<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HousingModel;
use App\Services\AuditLogService;
use App\Services\MediaOptimizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class HousingModelController extends Controller
{
    public function __construct(
        private readonly MediaOptimizationService $media,
        private readonly AuditLogService $audit,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $models = HousingModel::query()
            ->when($search !== '', static function ($q) use ($search): void {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
                $q->where(static function ($inner) use ($like): void {
                    $inner->where('title', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('badge', 'like', $like);
                });
            })
            ->when(in_array($status, ['active', 'inactive'], true), static fn ($q) => $q->where('is_active', $status === 'active'))
            ->ordered()
            ->get();

        return view('admin.housing-models.index', [
            'models' => $models,
            'totalActiveCount' => HousingModel::query()->active()->count(),
            'filters' => $request->only(['q', 'status']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $payload = $this->validateModel($request, true);

        if ($request->hasFile('image_file')) {
            $stored = $this->media->storeImage($request->file('image_file'), 'models', 1200);
            $payload['image_path'] = $stored['original'];
            $payload['webp_path'] = $stored['webp'];
        }

        $item = HousingModel::query()->create($payload);
        $this->audit->record('housing_model.created', $item);

        return back()->with('success', 'تمت إضافة نموذج السكن بنجاح.');
    }

    public function update(Request $request, HousingModel $housingModel): RedirectResponse
    {
        $payload = $this->validateModel($request, false);

        if ($request->hasFile('image_file')) {
            if (! str_starts_with((string) $housingModel->image_path, 'seed-demo/')) {
                $this->media->deleteIfLocal($housingModel->image_path, $housingModel->webp_path);
            }
            $stored = $this->media->storeImage($request->file('image_file'), 'models', 1200);
            $payload['image_path'] = $stored['original'];
            $payload['webp_path'] = $stored['webp'];
        }

        $housingModel->update($payload);
        $this->audit->record('housing_model.updated', $housingModel);

        return back()->with('success', 'تم تحديث نموذج السكن بنجاح.');
    }

    public function destroy(HousingModel $housingModel): RedirectResponse
    {
        if (! str_starts_with((string) $housingModel->image_path, 'seed-demo/')) {
            $this->media->deleteIfLocal($housingModel->image_path, $housingModel->webp_path);
        }
        $this->audit->record('housing_model.deleted', $housingModel);
        $housingModel->delete();

        return back()->with('success', 'تم حذف نموذج السكن بنجاح.');
    }

    /** @return array<string, mixed> */
    private function validateModel(Request $request, bool $isCreate): array
    {
        $v = $request->validate([
            'badge_ar' => ['nullable', 'string', 'max:35'],
            'badge_en' => ['nullable', 'string', 'max:40'],
            'title_ar' => ['required', 'string', 'max:50'],
            'title_en' => ['nullable', 'string', 'max:55'],
            'description_ar' => ['required', 'string', 'max:150'],
            'description_en' => ['nullable', 'string', 'max:170'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
            'image_file' => [$isCreate ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'title_ar.max' => 'عنوان الكارد يجب ألا يتجاوز 50 حرفاً.',
            'description_ar.max' => 'وصف الكارد يجب ألا يتجاوز 150 حرفاً للحفاظ على تناسق ارتفاع الكاردات.',
            'image_file.required' => 'يرجى رفع صورة معبّرة لنموذج السكن.',
        ]);

        return [
            'badge' => [
                'ar' => (string) (! empty($v['badge_ar']) ? $v['badge_ar'] : 'نموذج تشاركي'),
                'en' => (string) (! empty($v['badge_en']) ? $v['badge_en'] : 'Cooperative Model'),
            ],
            'title' => [
                'ar' => $v['title_ar'],
                'en' => (string) (! empty($v['title_en']) ? $v['title_en'] : $v['title_ar']),
            ],
            'description' => [
                'ar' => $v['description_ar'],
                'en' => (string) (! empty($v['description_en']) ? $v['description_en'] : $v['description_ar']),
            ],
            'sort_order' => (int) ($v['sort_order'] ?? 0),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ];
    }
}
