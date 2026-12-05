<?php

declare(strict_types=1);

namespace Tavaan\Engines\Upload;
use Tavaan\Engines\File\FileEngine;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۲ — Upload: بارگذاری امن فایل (phase 110، io).
 *
 * اعتبارسنجی خط PHP/حجم/پسوند و انتقال محتوا به مقصد امن.
 * وابستگی: engine.file، engine.image.
 */
final class UploadEngine extends AbstractEngine
{
    private const ALLOWED_DEFAULT = ['png', 'jpg', 'jpeg', 'gif', 'pdf', 'txt', 'zip'];

    public function __construct(private readonly FileEngine $file)
    {
    }

    /**
     * رسیدگی به ساختار شبیه $_FILES؛ مسیر ذخیرهٔ نسبی را برمی‌گرداند.
     *
     * @param array{name:string, tmp_name:string, error:int, size:int} $upload
     *
     * @return array{stored:string, bytes:int}
     */
    public function handle(array $upload, string $targetDir, ?array $allowedExt = null, int $maxBytes = 5_000_000): array
    {
        $allowed = $allowedExt ?? self::ALLOWED_DEFAULT;
        if (($upload['error'] ?? \UPLOAD_ERR_NO_FILE) !== \UPLOAD_ERR_OK) {
            \Tavaan\Exception\Infrastructure\FileWrite::raise('بارگذاری خطادار — upload error code: ' . (string) ($upload['error'] ?? '?'), ['error' => $upload['error'] ?? null]);
        }
        if (($upload['size'] ?? 0) <= 0 || $upload['size'] > $maxBytes) {
            \Tavaan\Exception\Infrastructure\FileWrite::raise('حجم بارگذاری نامجاز — upload size rejected: ' . (string) ($upload['size'] ?? 0), ['size' => $upload['size'] ?? null]);
        }
        $original = (string) ($upload['name'] ?? '');
        $ext = strtolower(pathinfo($original, \PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            \Tavaan\Exception\Infrastructure\FileWrite::raise('پسوند بارگذاری نامجاز — upload extension rejected: ' . $ext, ['ext' => $ext, 'allowed' => $allowed]);
        }
        $content = file_get_contents((string) ($upload['tmp_name'] ?? ''));
        if ($content === false) {
            \Tavaan\Exception\Infrastructure\FileWrite::raise('محتوای بارگذاری خوانا نیست — upload content unreadable', []);
        }
        $basename = bin2hex(random_bytes(8)) . '.' . $ext;
        $stored = rtrim($targetDir, '/') . '/' . $basename;
        $this->file->write($stored, $content);

        return ['stored' => $stored, 'bytes' => strlen($content)];
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.upload', version: '0.1.0', name: 'Upload', persianName: 'بارگذاری', layer: 2, phase: 110, group: 'io', dependsOn: ['engine.file', 'engine.image']);
    }
}
