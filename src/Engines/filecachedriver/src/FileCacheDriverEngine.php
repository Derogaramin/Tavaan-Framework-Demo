<?php

declare(strict_types=1);

namespace Tavaan\Engines\FileCacheDriver;

use Tavaan\Contracts\CacheDriverContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\File\FileEngine;

/**
 * موتور ۶۳ — درایور کش فایل (File Cache Driver).
 *
 * ذخیرهٔ هر آیتم به‌صورت JSON در ریشهٔ امن FileEngine با TTL و انقضای تنبل.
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
            \Tavaan\Exception\Infrastructure\Cache::raise('موتور فایل برای درایور کش تعیین نشده — file engine missing', []);
        }

        return $this->file;
    }

    private function path(string $key): string
    {
        return 'cache/' . hash('sha256', $key) . '.json';
    }

    public function set(string $key, mixed $value, int $ttlSeconds = 300): void
    {
        $payload = json_encode(['value' => $value, 'expires' => time() + $ttlSeconds], JSON_UNESCAPED_UNICODE) ?: '{}';
        $this->file()->write($this->path($key), $payload);
    }

    public function get(string $key): mixed
    {
        if (!$this->has($key)) {
            return null;
        }
        $data = json_decode($this->file()->read($this->path($key)), true);

        return $data['value'] ?? null;
    }

    public function has(string $key): bool
    {
        $f = $this->file();
        $p = $this->path($key);
        if (!$f->exists($p)) {
            return false;
        }
        $data = json_decode($f->read($p), true);
        if (!is_array($data)) {
            return false;
        }
        if (($data['expires'] ?? 0) < time()) {
            $f->delete($p);

            return false;
        }

        return true;
    }

    public function delete(string $key): void
    {
        $f = $this->file();
        $p = $this->path($key);
        if ($f->exists($p)) {
            $f->delete($p);
        }
    }

    public function flush(): void
    {
        $f = $this->file();
        try {
            foreach ($f->listFiles('cache') as $name) {
                $f->delete('cache/' . $name);
            }
        } catch (\Throwable) {
            // دایرکتوری کش وجود ندارد؛ چیزی برای شستشو نیست
        }
    }

    protected function isHealthyCheck(): bool
    {
        return true;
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
