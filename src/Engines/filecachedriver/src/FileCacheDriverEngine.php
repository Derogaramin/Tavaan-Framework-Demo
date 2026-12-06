<?php

declare(strict_types=1);

namespace Tavaan\Engines\FileCacheDriver;

use Tavaan\Contracts\CacheDriverContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\FileCacheDriver\Exceptions\FileCacheDriverEngineException;
use Tavaan\Exception\Infrastructure\FileNotFound;

/**
 * موتور ۶۳ — درایور کش فایل (File Cache Driver، پایدار روی دیسک).
 *
 * ذخیرهٔ هر آیتم به‌صورت JSON در ریشهٔ امن FileEngine با TTL و انقضای تنزلانه.
 * برخلاف درایورهای درون‌حافظه‌ای، این موتور پایدار است (دیسک)؛ survival=vital
 * باقی می‌ماند (معیار اصلاحِ survival فقط برای موتورهای درون‌حافظه‌ای اعمال شد).
 *
 * پاکسازی: JSON_THROW_ON_ERROR (بدون بازگشت خاموش به '{}')؛ خطای کدگذاری →
 * FileCacheDriverEngineException. get تک‌گذره است (خواندن + decode + بررسی
 * انقضا در همان گذر). delete بدون guard افزونِ exists. flush فقط FileNotFound
 * را مهار می‌کند. isHealthy: file !== null. gc() پیمایش LRU (اختیاری).
 * phase 610، layer 1، group cache، profile shared+full، survival vital، swappable true.
 * وابستگی: engine.cache، engine.file.
 */
final class FileCacheDriverEngine extends AbstractEngine implements CacheDriverContract
{
    public function __construct(private readonly ?FileEngine $file = null)
    {
    }

    private function file(): FileEngine
    {
        if ($this->file === null) {
            FileCacheDriverEngineException::raise(
                'موتور فایل برای درایور کش تعیین نشده — file engine missing',
                [],
            );
        }

        return $this->file;
    }

    private function path(string $key): string
    {
        return 'cache/' . hash('sha256', $key) . '.json';
    }

    public function set(string $key, mixed $value, int $ttlSeconds = 300): void
    {
        try {
            $payload = json_encode(
                ['value' => $value, 'expires' => time() + max(0, $ttlSeconds)],
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
            );
        } catch (\JsonException $e) {
            FileCacheDriverEngineException::raise(
                'شکست کدگذاری JSON ارزش کش — cache encode failed',
                ['keyHash' => hash('sha256', $key)],
                $e,
            );
        }
        $this->file()->write($this->path($key), $payload);
    }

    public function get(string $key): mixed
    {
        // تک‌گذره: خواندن + decode + بررسی انقضا در همان گذر.
        $f = $this->file();
        $p = $this->path($key);
        if (!$f->exists($p)) {
            return null;
        }
        $raw = $f->read($p);
        try {
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($data) || ($data['expires'] ?? 0) < time()) {
            if (is_array($data) && ($data['expires'] ?? 0) < time()) {
                $f->delete($p);
            }

            return null;
        }

        return $data['value'] ?? null;
    }

    public function has(string $key): bool
    {
        // تک‌گذره: وجود + decode + بررسی انقضا در همان گذر (انقضا پاک می‌شود).
        $f = $this->file();
        $p = $this->path($key);
        if (!$f->exists($p)) {
            return false;
        }
        try {
            $data = json_decode($f->read($p), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return false;
        }
        if (!is_array($data) || ($data['expires'] ?? 0) < time()) {
            if (is_array($data) && ($data['expires'] ?? 0) < time()) {
                $f->delete($p);
            }

            return false;
        }

        return true;
    }

    public function delete(string $key): void
    {
        // بدون guard افزونِ exists — delete خودِ FileEngine غیبت را خاموش مدیریت می‌کند.
        $this->file()->delete($this->path($key));
    }

    public function flush(): void
    {
        $f = $this->file();
        try {
            foreach ($f->listFiles('cache') as $name) {
                $f->delete('cache/' . $name);
            }
        } catch (FileNotFound) {
            // دایرکتوری کش وجود ندارد؛ چیزی برای شستشو نیست.
        }
    }

    /**
     * پیمایش gc اختیاری: حذف آیتم‌های منقضی‌شده (بر اساس mtime به‌عنوان LRU تقریبی).
     *
     * @return int تعداد آیتم‌های پاک‌شده
     */
    public function gc(): int
    {
        $f = $this->file();
        $removed = 0;
        try {
            foreach ($f->listFiles('cache') as $name) {
                $p = 'cache/' . $name;
                $raw = $f->read($p);
                try {
                    $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
                } catch (\JsonException) {
                    $f->delete($p);
                    $removed++;
                    continue;
                }
                if (!is_array($data) || ($data['expires'] ?? 0) < time()) {
                    $f->delete($p);
                    $removed++;
                }
            }
        } catch (FileNotFound) {
            // بدون دایرکتوری کش.
        }

        return $removed;
    }

    /** سلامت: FileEngine تزریق‌شده باید در دسترس باشد. */
    protected function isHealthyCheck(): bool
    {
        return $this->file !== null;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.cache.file',
            version: '0.1.0',
            name: 'File Cache Driver',
            persianName: 'درایور کش فایل',
            contract: 'EngineContract',
            layer: 1,
            phase: 610,
            group: 'cache',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: ['engine.cache', 'engine.file'],
            swappable: true,
            minImplementations: 1,
        );
    }
}
