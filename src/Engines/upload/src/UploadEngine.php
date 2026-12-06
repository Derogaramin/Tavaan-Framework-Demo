<?php

declare(strict_types=1);

namespace Tavaan\Engines\Upload;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\Upload\Exceptions\UploadEngineException;

/**
 * موتور ۱۲ — Upload: بارگذاری امن فایل (phase 110، io).
 *
 * مهارهای امنیتی: خطای PHP، پسوند مجاز، فهرست سیاه پسوندهای اجرایی،
 * پسوندهای دوگانه (shell.php.pdf)، حجم واقعی (filesize نه اعلام کاربر)،
 * تطابق MIME (finfo_file در برابر نگاشت پسوند→MIME)، و گارد is_uploaded_file
 * برای رد tmp_name جعلی (خواندن /etc/passwd). وابستگی: engine.file.
 */
final class UploadEngine extends AbstractEngine
{
    public function __construct(
        private readonly FileEngine $file,
        private readonly UploadProfile $profile = new UploadProfile(),
    ) {
    }

    /**
     * رسیدگی به ساختار شبیه $_FILES؛ مسیر ذخیرهٔ نسبی را برمی‌گرداند.
     *
     * @param array{name?:string, tmp_name?:string, error?:int, size?:int} $upload
     *
     * @return array{stored:string, bytes:int}
     */
    public function handle(array $upload, string $targetDir, ?UploadProfile $profile = null): array
    {
        $profile = $profile ?? $this->profile;
        $this->assertError($upload);
        $original = (string) ($upload['name'] ?? '');
        $tmp = (string) ($upload['tmp_name'] ?? '');
        $this->assertName($original, $profile);
        $this->assertUploaded($tmp);
        $this->assertSize($tmp, $profile);
        $this->assertMime($tmp, $original, $profile);
        $stored = rtrim($targetDir, '/') . '/' . bin2hex(random_bytes(8)) . '.' . $this->extension($original);
        if (!move_uploaded_file($tmp, $this->file->safePath($stored))) {
            UploadEngineException::raise('شکست انتقال بارگذاری — upload move failure: ' . $stored, ['stored' => $stored]);
        }

        return ['stored' => $stored, 'bytes' => (int) filesize($this->file->safePath($stored))];
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.upload',
            version: '0.1.0',
            name: 'Upload',
            persianName: 'بارگذاری',
            contract: 'EngineContract',
            layer: 2,
            phase: 110,
            group: 'io',
            dependsOn: ['engine.file'],
        );
    }

    private function assertError(array $upload): void
    {
        if (($upload['error'] ?? \UPLOAD_ERR_NO_FILE) !== \UPLOAD_ERR_OK) {
            UploadEngineException::raise('بارگذاری خطادار — upload error code: ' . (string) ($upload['error'] ?? '?'), ['error' => $upload['error'] ?? null]);
        }
    }

    /**
     * گارد is_uploaded_file — باید پیش از هر خوانش tmp_name (assertSize/assertMime)
     * اجرا شود تا یک tmp_name جعلی «oracle» نشود (نشتی وجود/حجم/MIME فایل).
     */
    private function assertUploaded(string $tmp): void
    {
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            UploadEngineException::raise('tmp_name جعلی — not an uploaded file: ' . $tmp, ['tmp' => $tmp]);
        }
    }

    private function assertName(string $original, UploadProfile $profile): void
    {
        if ($original === '') {
            UploadEngineException::raise('نام بارگذاری خالی — empty upload name', []);
        }
        $lower = strtolower(basename($original));
        $segments = explode('.', $lower);
        if (count($segments) < 2) {
            UploadEngineException::raise('بارگذاری بدون پسوند — no extension: ' . $original, ['name' => $original]);
        }
        $ext = (string) end($segments);
        if (in_array($ext, $profile->denyList, true)) {
            UploadEngineException::raise('پسوند سیاه — denied extension: ' . $ext, ['ext' => $ext]);
        }
        if (!in_array($ext, $profile->allowedExts, true)) {
            UploadEngineException::raise('پسوند نامجاز — upload extension rejected: ' . $ext, ['ext' => $ext, 'allowed' => $profile->allowedExts]);
        }
        if (count($segments) > 2) {
            for ($i = 0; $i < count($segments) - 1; $i++) {
                if (in_array($segments[$i], $profile->denyList, true)) {
                    UploadEngineException::raise('پسوند دوگانه خطرناک — double extension attack: ' . $original, ['name' => $original]);
                }
            }
        }
    }

    private function assertSize(string $tmp, UploadProfile $profile): void
    {
        if ($tmp === '' || !is_file($tmp)) {
            UploadEngineException::raise('فایل موقت یافت نشد — tmp file missing: ' . $tmp, ['tmp' => $tmp]);
        }
        $bytes = (int) filesize($tmp);
        if ($bytes <= 0 || $bytes > $profile->maxBytes) {
            UploadEngineException::raise('حجم بارگذاری نامجاز — upload size rejected: ' . $bytes, ['size' => $bytes, 'max' => $profile->maxBytes]);
        }
    }

    private function assertMime(string $tmp, string $original, UploadProfile $profile): void
    {
        $ext = $this->extension($original);
        $expected = $profile->mimeMap[$ext] ?? null;
        if ($expected === null) {
            UploadEngineException::raise('MIME نامشخّص برای پسوند — no MIME map for ext: ' . $ext, ['ext' => $ext]);
        }
        $finfo = new \finfo(\FILEINFO_MIME_TYPE);
        $detected = (string) $finfo->file($tmp);
        if ($detected !== $expected) {
            UploadEngineException::raise('عدم تطابق MIME — MIME mismatch: ' . $detected . ' ≠ ' . $expected, ['detected' => $detected, 'expected' => $expected]);
        }
    }

    private function extension(string $original): string
    {
        return strtolower((string) pathinfo($original, \PATHINFO_EXTENSION));
    }
}
