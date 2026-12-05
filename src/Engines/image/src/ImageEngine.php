<?php

declare(strict_types=1);

namespace Tavaan\Engines\Image;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۱ — Image: پردازش تصویر با GD (phase 100، io).
 *
 * اطلاعات، تغییر اندازه و بندانگشتی PNG/JPEG؛ ورودی/خروجی باینری مهارشده.
 * وابستگی: engine.file.
 */
final class ImageEngine extends AbstractEngine
{
    /** @return array{width:int, height:int, type:string} */
    public function info(string $binary): array
    {
        $info = getimagesizefromstring($binary);
        if ($info === false) {
            \Tavaan\Exception\Infrastructure\FileWrite::raise('تصویر نامعتبر است — invalid image data', []);
        }
        [$width, $height] = $info;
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
        $source = imagecreatefromstring($binary);
        if ($source === false) {
            \Tavaan\Exception\Infrastructure\FileWrite::raise('تصویر نامعتبر است — invalid image data', []);
        }
        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        imagesavealpha($target, true);
        $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
        imagefill($target, 0, 0, $transparent);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, imagesx($source), imagesy($source));
        ob_start();
        $ok = imagepng($target, null, 6);
        $out = (string) ob_get_clean();
        imagedestroy($source);
        imagedestroy($target);
        if (!$ok) {
            \Tavaan\Exception\Infrastructure\FileWrite::raise('شکست کدگذاری PNG — png encode failure', []);
        }

        return $out;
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
        return new Manifest(id: 'engine.image', version: '0.1.0', name: 'Image', persianName: 'تصویر', layer: 2, phase: 100, group: 'io', dependsOn: ['engine.file']);
    }
}
