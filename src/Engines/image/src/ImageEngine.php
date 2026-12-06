<?php

declare(strict_types=1);

namespace Tavaan\Engines\Image;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Image\Exceptions\ImageEngineException;

/**
 * موتور ۱۱ — Image: پردازش تصویر با GD (phase 100، io).
 *
 * مهارهای امنیتی: بمبِ گشودایش (سقف پیکسل/بُعد پیش از رمزگشایی)، بررسی
 * حافظه پیش از imagecreatefromstring، و بررسی صریح === false پس از
 * @imagecreatefromstring. شکست کدگذاری PNG پیش از بازگشت رد می‌شود.
 * وابستگی: engine.file.
 */
final class ImageEngine extends AbstractEngine
{
    private const int MAX_PIXELS = 50_000_000;
    private const int MAX_DIM = 20000;

    /** @return array{width:int, height:int, type:string} */
    public function info(string $binary): array
    {
        $info = getimagesizefromstring($binary);
        if ($info === false) {
            ImageEngineException::raise('تصویر نامعتبر است — invalid image data', []);
        }
        [$width, $height] = $info;
        $this->assertSafeDimensions((int) $width, (int) $height);
        $type = match ($info[2]) {
            \IMAGETYPE_PNG => 'png',
            \IMAGETYPE_JPEG => 'jpeg',
            \IMAGETYPE_GIF => 'gif',
            default => 'unknown',
        };

        return ['width' => (int) $width, 'height' => (int) $height, 'type' => $type];
    }

    /** تغییر اندازه به PNG. */
    public function resizeToPng(string $binary, int $targetWidth, int $targetHeight): string
    {
        ['width' => $srcW, 'height' => $srcH] = $this->info($binary);
        $this->assertSafeDimensions($targetWidth, $targetHeight);
        $this->assertMemoryAvailable($srcW * $srcH + $targetWidth * $targetHeight);
        $source = @imagecreatefromstring($binary);
        if ($source === false) {
            ImageEngineException::raise('تصویر نامعتبر است — invalid image data', []);
        }
        try {
            return $this->renderResized($source, $srcW, $srcH, $targetWidth, $targetHeight);
        } finally {
            imagedestroy($source);
        }
    }

    /** بندانگشتی با حفظ نسبت (بلندترین ضلع = size). */
    public function thumbnailPng(string $binary, int $size): string
    {
        ['width' => $w, 'height' => $h] = $this->info($binary);
        $scale = $size / max($w, $h);

        return $this->resizeToPng($binary, max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)));
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.image',
            version: '0.1.0',
            name: 'Image',
            persianName: 'تصویر',
            contract: 'EngineContract',
            layer: 2,
            phase: 100,
            group: 'io',
            dependsOn: ['engine.file'],
        );
    }

    private function assertSafeDimensions(int $width, int $height): void
    {
        if ($width <= 0 || $height <= 0) {
            ImageEngineException::raise('ابعاد نامعتبر — invalid dimensions: ' . $width . 'x' . $height, ['width' => $width, 'height' => $height]);
        }
        if ($width > self::MAX_DIM || $height > self::MAX_DIM) {
            ImageEngineException::raise('بُعد بیش از حد — dimension too large: ' . $width . 'x' . $height, ['width' => $width, 'height' => $height]);
        }
        if ($width * $height > self::MAX_PIXELS) {
            ImageEngineException::raise('بمب گشودایش — pixel bomb: ' . $width . 'x' . $height, ['width' => $width, 'height' => $height]);
        }
    }

    private function assertMemoryAvailable(int $pixels): void
    {
        $limit = $this->parsedMemoryLimit();
        if ($limit <= 0) {
            return; // بدون سقف (-1)
        }
        $required = $pixels * 4 + 8 * 1024 * 1024; // بافر سربار
        if (memory_get_usage(true) + $required > $limit) {
            ImageEngineException::raise('حافظه ناکافی — memory budget exceeded: ' . $required, ['required' => $required, 'limit' => $limit]);
        }
    }

    private function parsedMemoryLimit(): int
    {
        $raw = (string) ini_get('memory_limit');
        if ($raw === '' || $raw === '-1') {
            return -1;
        }
        $value = (int) $raw;
        $unit = strtolower(substr($raw, -1));
        $mult = match ($unit) {
            'g' => 1024 * 1024 * 1024,
            'm' => 1024 * 1024,
            'k' => 1024,
            default => 1,
        };

        return $value * $mult;
    }

    /** @param resource $source */
    private function renderResized($source, int $srcW, int $srcH, int $targetWidth, int $targetHeight): string
    {
        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        if ($target === false) {
            ImageEngineException::raise('شکست ساخت بوم — canvas create failure', []);
        }
        try {
            imagesavealpha($target, true);
            $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
            imagefill($target, 0, 0, $transparent);
            imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $srcW, $srcH);
            ob_start();
            $ok = imagepng($target, null, 6);
            $out = (string) ob_get_clean();
            if (!$ok) {
                ImageEngineException::raise('شکست کدگذاری PNG — png encode failure', []);
            }

            return $out;
        } finally {
            imagedestroy($target);
        }
    }
}
