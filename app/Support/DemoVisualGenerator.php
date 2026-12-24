<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Generates clean, lightweight architectural PNG/WebP placeholders & valid PDF brochures
 * for the realistic showcase seeder (zero broken images, zero external hotlinks).
 */
final class DemoVisualGenerator
{
    public static function ensureArchitecturalImage(
        string $relativePath,
        string $title,
        string $subtitle,
        array $bgRgb = [18, 65, 45],
        array $accentRgb = [215, 236, 167],
        int $width = 1200,
        int $height = 750,
        bool $isFloorPlan = false
    ): string {
        if (Storage::disk('public')->exists($relativePath)) {
            return $relativePath;
        }

        if (! extension_loaded('gd')) {
            return $relativePath;
        }

        $img = imagecreatetruecolor($width, $height);
        if ($img === false) {
            return $relativePath;
        }

        $bg = imagecolorallocate($img, $bgRgb[0], $bgRgb[1], $bgRgb[2]);
        $accent = imagecolorallocate($img, $accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $white = imagecolorallocate($img, 246, 246, 238);
        $grid = imagecolorallocate($img, min(255, $bgRgb[0] + 22), min(255, $bgRgb[1] + 22), min(255, $bgRgb[2] + 22));
        $dark = imagecolorallocate($img, max(0, $bgRgb[0] - 12), max(0, $bgRgb[1] - 12), max(0, $bgRgb[2] - 12));

        imagefilledrectangle($img, 0, 0, $width, $height, $bg);

        // Architectural blueprint grid
        for ($x = 0; $x < $width; $x += 48) {
            imageline($img, $x, 0, $x, $height, $grid);
        }
        for ($y = 0; $y < $height; $y += 48) {
            imageline($img, 0, $y, $width, $y, $grid);
        }

        if ($isFloorPlan) {
            // Crisp architectural floor plan rooms & dimensions
            imagerectangle($img, 140, 110, $width - 140, $height - 140, $accent);
            imagerectangle($img, 144, 114, $width - 144, $height - 144, $accent);
            imageline($img, (int) ($width * 0.52), 110, (int) ($width * 0.52), $height - 140, $white);
            imageline($img, 140, (int) ($height * 0.48), (int) ($width * 0.52), (int) ($height * 0.48), $white);
            imageline($img, (int) ($width * 0.52), (int) ($height * 0.58), $width - 140, (int) ($height * 0.58), $white);
            imagestring($img, 5, 190, 210, 'RECEPTION & DINING', $accent);
            imagestring($img, 5, 190, 440, 'KITCHEN & TERRACE', $white);
            imagestring($img, 5, (int) ($width * 0.57), 220, 'MASTER SUITE + DRESSING', $accent);
            imagestring($img, 5, (int) ($width * 0.57), 470, 'BEDROOMS 2 & 3', $white);
        } else {
            // Architectural building elevation silhouette
            $bLeft = (int) ($width * 0.18);
            $bRight = (int) ($width * 0.82);
            $bTop = (int) ($height * 0.22);
            $bBottom = (int) ($height * 0.84);
            imagefilledrectangle($img, $bLeft, $bTop, $bRight, $bBottom, $dark);
            imagerectangle($img, $bLeft, $bTop, $bRight, $bBottom, $accent);

            $cols = 4;
            $rows = 4;
            $winW = (int) (($bRight - $bLeft - 100) / $cols);
            $winH = (int) (($bBottom - $bTop - 120) / $rows);
            for ($r = 0; $r < $rows; $r++) {
                for ($c = 0; $c < $cols; $c++) {
                    $wx = $bLeft + 35 + $c * ($winW + 12);
                    $wy = $bTop + 35 + $r * ($winH + 14);
                    $fill = (($r + $c) % 3 === 0) ? $accent : $white;
                    imagefilledrectangle($img, $wx, $wy, $wx + $winW - 8, $wy + $winH - 8, $fill);
                }
            }
            imagefilledrectangle($img, (int) ($width * 0.1), $bBottom, (int) ($width * 0.9), $bBottom + 8, $accent);
        }

        // Clean bottom brand ribbon
        imagefilledrectangle($img, 0, $height - 86, $width, $height, $dark);
        imagestring($img, 5, 40, $height - 62, 'MELK REAL ESTATE  |  '.$title, $accent);
        imagestring($img, 4, 40, $height - 34, $subtitle, $white);

        ob_start();
        if (str_ends_with($relativePath, '.webp') && function_exists('imagewebp')) {
            imagewebp($img, null, 84);
        } else {
            imagepng($img, null, 6);
        }
        $bytes = (string) ob_get_clean();
        imagedestroy($img);

        Storage::disk('public')->put($relativePath, $bytes);

        return $relativePath;
    }

    /**
     * Generates a valid, lightweight PDF 1.4 project brochure with proper %PDF- header.
     */
    public static function ensurePdfBrochure(string $relativePath, string $projectCode, string $projectTitleEn): string
    {
        if (Storage::disk('public')->exists($relativePath)) {
            return $relativePath;
        }

        $safeTitle = preg_replace('/[^A-Za-z0-9 \-\.\(\)]/', '', $projectTitleEn) ?: 'MELK Project';
        $safeCode = preg_replace('/[^A-Za-z0-9\-]/', '', $projectCode) ?: 'MELK';

        $stream = "BT\n/F1 20 Tf\n50 750 Td\n(MELK COOPERATIVE REAL ESTATE) Tj\n"
            ."0 -36 Td\n/F1 15 Tf\n(Official Project Brochure - {$safeCode}) Tj\n"
            ."0 -28 Td\n/F1 12 Tf\n({$safeTitle}) Tj\n"
            ."0 -30 Td\n(Build-at-Cost Owners Union Model | Unified Project Bank Account) Tj\n"
            ."0 -22 Td\n(Transparent Cost Breakdown | Authenticated Land Share Contracts) Tj\n"
            ."0 -34 Td\n(Contact: info@melkrealestate.eg | WhatsApp: +20 100 000 0000) Tj\nET\n";

        $len = strlen($stream);
        $pdf = "%PDF-1.4\n"
            ."1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            ."2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            ."3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >> endobj\n"
            ."4 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n"
            ."5 0 obj << /Length {$len} >> stream\n{$stream}endstream endobj\n"
            ."xref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000241 00000 n \n0000000309 00000 n \n"
            ."trailer << /Size 6 /Root 1 0 R >>\nstartxref\n".(360 + $len)."\n%%EOF\n";

        Storage::disk('public')->put($relativePath, $pdf);

        return $relativePath;
    }
}
