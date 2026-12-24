<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;

final class MediaOptimizationService
{
    /**
     * Validates real image bytes, scales down huge uploads, and saves original + optimized WebP.
     *
     * @return array{original: string, webp: string|null}
     */
    public function storeImage(UploadedFile $file, string $directory, int $maxWidth = 1600, int $quality = 82): array
    {
        $mime = (string) $file->getMimeType();
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw ValidationException::withMessages(['image' => 'نوع الصورة غير مدعوم. يُسمح فقط بـ JPG أو PNG أو WebP.']);
        }

        // Verify actual image dimensions (blocks polyglot/fake files)
        $realPath = $file->getRealPath();
        if ($realPath === false || @getimagesize($realPath) === false) {
            throw ValidationException::withMessages(['image' => 'الملف المرفوع ليس صورة صالحة.']);
        }

        $safeDir = trim($directory, '/');
        $uuid = Str::uuid()->toString();
        $ext = match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        $originalPath = "{$safeDir}/{$uuid}.{$ext}";
        Storage::disk('public')->putFileAs($safeDir, $file, "{$uuid}.{$ext}");

        $webpPath = null;
        if (extension_loaded('gd')) {
            try {
                $manager = ImageManager::usingDriver(GdDriver::class);
                $image = $manager->decodePath($realPath);
                if ($image->width() > $maxWidth) {
                    $image->scaleDown(width: $maxWidth);
                }
                $encoded = $image->encodeUsingMediaType('image/webp', quality: $quality);
                $webpCandidate = "{$safeDir}/{$uuid}.webp";
                Storage::disk('public')->put($webpCandidate, (string) $encoded);
                $webpPath = $webpCandidate;
            } catch (\Throwable) {
                $webpPath = null;
            }
        }

        return [
            'original' => $originalPath,
            'webp' => $webpPath,
        ];
    }

    /**
     * Validates real PDF magic header (%PDF-) and stores with randomized UUID filename.
     */
    public function storePdfBrochure(UploadedFile $file, string $directory = 'brochures'): string
    {
        $realPath = $file->getRealPath();
        if ($realPath === false) {
            throw ValidationException::withMessages(['brochure_file' => 'ملف PDF غير صالح.']);
        }

        $handle = @fopen($realPath, 'rb');
        $header = $handle !== false ? (string) fread($handle, 5) : '';
        if ($handle !== false) {
            fclose($handle);
        }

        if ($header !== '%PDF-') {
            throw ValidationException::withMessages(['brochure_file' => 'الملف المرفوع لا يحمل توقيع PDF حقيقي صالح.']);
        }

        $safeDir = trim($directory, '/');
        $filename = Str::uuid()->toString().'.pdf';
        Storage::disk('public')->putFileAs($safeDir, $file, $filename);

        return "{$safeDir}/{$filename}";
    }

    public function deleteIfLocal(?string ...$paths): void
    {
        foreach ($paths as $path) {
            if ($path === null || $path === '') {
                continue;
            }
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
                continue;
            }
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }
    }
}
