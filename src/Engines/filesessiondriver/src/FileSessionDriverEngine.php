<?php

declare(strict_types=1);

namespace Tavaan\Engines\FileSessionDriver;

use Tavaan\Contracts\Manifest;
use Tavaan\Contracts\SessionDriverContract;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Encryption\EncryptionEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\Session\SessionEngine;

/**
 * موتور ۳۲ — File Session Driver: راه‌انداز فایلی نشست (phase 410، security).
 *
 * پیاده‌ساز SessionDriverContract به‌عنوان backend جایگزین برای Cache. بار نشست
 * به‌صورت JSON در ریشهٔ امن نوشته/خوانده می‌شود. با تزریق EncryptionEngine،
 * بار به‌صورت رمزنگاری‌شده AES-256-GCM با AAD=sessionId ذخیره می‌شود (بستن
 * replay متقاطع نشست + ضد خواندن درجا). قفل flock هر نشست از فساد رقابتی
 * جلوگیری می‌کند. gc فایل‌های منقضی‌شده را هرس می‌کند.
 *
 * وابستگی: engine.session، engine.file، engine.encryption.
 */
final class FileSessionDriverEngine extends AbstractEngine implements SessionDriverContract
{
    private const DIR = 'sessions';

    public function __construct(
        private readonly SessionEngine $session,
        private readonly FileEngine $file,
        private readonly ?EncryptionEngine $encryption = null,
    ) {}

    /** ذخیرهٔ بار نشست جاری (رمزنگاری‌شده اگر Encryption تزریق‌شده باشد). @param array<string, mixed> $payload */
    public function save(array $payload): void
    {
        $sessionId = $this->session->id();
        $this->withLock($sessionId, function () use ($sessionId, $payload): void {
            $json = json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '{}';
            $content = $this->encryption !== null
                ? $this->encryption->encrypt($json, $sessionId)
                : $json;
            $this->file->write($this->relative($sessionId), $content);
        });
    }

    /** @return array<string, mixed> */
    public function load(string $sessionId): array
    {
        return $this->withLock($sessionId, function () use ($sessionId): array {
            $path = $this->relative($sessionId);
            if (!$this->file->exists($path)) {
                \Tavaan\Exception\Infrastructure\FileNotFound::raise(
                    'نشست فایلی یافت نشد — file session not found: ' . $sessionId,
                    ['session' => $sessionId],
                );
            }
            $content = $this->file->read($path);
            $json = $this->encryption !== null
                ? $this->encryption->decrypt($content, $sessionId)
                : $content;

            return json_decode($json, true) ?: [];
        });
    }

    public function forget(string $sessionId): void
    {
        $this->file->delete($this->relative($sessionId));
    }

    public function exists(string $sessionId): bool
    {
        return $this->file->exists($this->relative($sessionId));
    }

    /**
     * هرس فایل‌های نشست منقضی‌شده (GC).
     *
     * @param int $maxLifetimeSeconds حداکثر عمر مجاز بر ثانیه
     * @param int $probability        احتمال اجرا (۱-۱۰۰؛ ۱۰۰ = همیشه)
     * @return int تعداد فایل‌های حذف‌شده
     */
    public function gc(int $maxLifetimeSeconds, int $probability = 100): int
    {
        if ($probability < 100 && random_int(1, 100) > $probability) {
            return 0;
        }
        if (!$this->directoryExists()) {
            return 0;
        }
        $now = time();
        $removed = 0;
        foreach ($this->file->listFiles(self::DIR) as $entry) {
            if (str_starts_with($entry, '.lock.')) {
                continue; // فایل قفل از GC مستثنی
            }
            $path = $this->file->safePath(self::DIR . '/' . $entry);
            if (is_file($path) && filemtime($path) < $now - $maxLifetimeSeconds) {
                @unlink($path);
                $removed++;
            }
        }

        return $removed;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.session.file-driver',
            version: '0.1.0',
            name: 'File Session Driver',
            persianName: 'راه‌انداز نشست فایلی',
            layer: 2,
            phase: 410,
            group: 'security',
            dependsOn: ['engine.session', 'engine.file', 'engine.encryption'],
            swappable: true,
        );
    }

    /** مسیر نسبی فایل نشست ( sanitized id ). */
    private function relative(string $sessionId): string
    {
        return self::DIR . '/' . preg_replace('/[^a-f0-9]/', '', $sessionId) . '.json';
    }

    /** اجرای فراخوانی درون قفل flock اختصاصی هر نشست (ضد فساد رقابتی). */
    private function withLock(string $sessionId, callable $fn): mixed
    {
        $this->file->ensureDirectory(self::DIR);
        $safeId = preg_replace('/[^a-f0-9]/', '', $sessionId);
        $lockHandle = fopen($this->file->safePath(self::DIR . '/.lock.' . $safeId), 'c+');
        if ($lockHandle === false) {
            \Tavaan\Exception\Infrastructure\FileWrite::raise(
                'باز کردن فایل قفل نشست شکست خورد — lock file open failure',
                ['session' => $sessionId],
            );
        }
        try {
            flock($lockHandle, \LOCK_EX);

            return $fn();
        } finally {
            flock($lockHandle, \LOCK_UN);
            fclose($lockHandle);
        }
    }

    /** آیا دایرکتوری نشست موجود است؟ (بدون استثنا بر خلاف listFiles). */
    private function directoryExists(): bool
    {
        return is_dir($this->file->safePath(self::DIR));
    }
}
