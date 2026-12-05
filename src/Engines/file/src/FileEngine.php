<?php

declare(strict_types=1);

namespace Tavaan\Engines\File;

use Tavaan\Contracts\EngineContract;
use Tavaan\Contracts\LifecycleContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Exception\Engine\Boot as EngineBoot;
use Tavaan\Exception\Engine\Shutdown as EngineShutdown;
use Tavaan\Exception\Infrastructure\FileNotFound;
use Tavaan\Exception\Infrastructure\FileWrite;
use Tavaan\Exception\Infrastructure\PathTraversal;

/**
 * موتور ۶ — File: ورودی/خروجی امن فایل (layer 1، phase 50، group io).
 *
 * هر مسیر نسبی باید درون ریشهٔ مجاز بماند (حفاظت PathTraversal)؛
 * هیچ شکست سکوتی مجاز نیست — همهٔ خطاها استثنای نوع‌دار.
 * وابستگی: engine.config.
 */
final class FileEngine implements EngineContract
{
    private string $state = LifecycleContract::STATE_NEW;
    private string $root = '/tmp';

    public function register(): void
    {
        $this->state = LifecycleContract::STATE_REGISTERED;
    }

    public function boot(): void
    {
        if ($this->state !== LifecycleContract::STATE_REGISTERED) {
            EngineBoot::raise('بوت بدون register مجاز نیست — boot before register', ['state' => $this->state]);
        }
        if (!is_dir($this->root)) {
            @mkdir($this->root, 0777, true);
        }
        $this->state = LifecycleContract::STATE_BOOTED;
    }

    public function shutdown(): void
    {
        if ($this->state !== LifecycleContract::STATE_BOOTED) {
            EngineShutdown::raise('خاموشی فقط از حالت booted مجاز است — shutdown only from booted', ['state' => $this->state]);
        }
        $this->state = LifecycleContract::STATE_SHUTDOWN;
    }

    public function state(): string
    {
        return $this->state;
    }

    public function isHealthy(): bool
    {
        return $this->state === LifecycleContract::STATE_BOOTED && is_dir($this->root);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.file',
            version: '0.1.0',
            name: 'File',
            persianName: 'فایل',
            contract: 'EngineContract',
            layer: 1,
            phase: 50,
            group: 'io',
            dependsOn: ['engine.config'],
        );
    }

    /** تنظیم ریشهٔ مجاز. */
    public function useRoot(string $root): void
    {
        if (!is_dir($root)) {
            @mkdir($root, 0777, true);
        }
        $real = realpath($root);
        if ($real === false) {
            FileWrite::raise('ریشهٔ مجاز قابل ساخت نیست — root not creatable: ' . $root, ['root' => $root]);
        }
        $this->root = rtrim($real, '/');
    }

    /** حل مسیر امن؛ خروج از ریشه = استثنای PathTraversal. */
    public function safePath(string $relative): string
    {
        $parts = [];
        foreach (explode('/', str_replace('\\', '/', $relative)) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                if ($parts === []) {
                    PathTraversal::raise('خروج از ریشهٔ مجاز — path traversal: ' . $relative, ['relative' => $relative]);
                }
                array_pop($parts);
                continue;
            }
            $parts[] = $segment;
        }
        $candidate = $this->root . '/' . implode('/', $parts);
        if ($candidate !== $this->root && !str_starts_with($candidate, $this->root . '/')) {
            PathTraversal::raise('خروج از ریشهٔ مجاز — path traversal: ' . $relative, ['relative' => $relative]);
        }

        return $candidate;
    }

    public function exists(string $relative): bool
    {
        return is_file($this->safePath($relative));
    }

    /** خواندن کامل فایل؛ غیبت = FileNotFound. */
    public function read(string $relative): string
    {
        $path = $this->safePath($relative);
        if (!is_file($path)) {
            FileNotFound::raise('فایل یافت نشد — file not found: ' . $relative, ['path' => $relative]);
        }
        $content = file_get_contents($path);
        if ($content === false) {
            FileWrite::raise('شکست خواندن فایل — file read failure: ' . $relative, ['path' => $relative]);
        }

        return $content;
    }

    /** نوشتن اتمیک (نوشتن موقت + rename). */
    public function write(string $relative, string $content): void
    {
        $path = $this->safePath($relative);
        $this->ensureDirectory(dirname($relative));
        $tmp = $path . '.tmp' . bin2hex(random_bytes(4));
        if (file_put_contents($tmp, $content) === false || !rename($tmp, $path)) {
            @unlink($tmp);
            FileWrite::raise('شکست نوشتن فایل — file write failure: ' . $relative, ['path' => $relative]);
        }
    }

    public function append(string $relative, string $content): void
    {
        $path = $this->safePath($relative);
        $this->ensureDirectory(dirname($relative));
        if (file_put_contents($path, $content, \FILE_APPEND) === false) {
            FileWrite::raise('شکست افزودن به فایل — file append failure: ' . $relative, ['path' => $relative]);
        }
    }

    public function delete(string $relative): void
    {
        $path = $this->safePath($relative);
        if (is_file($path) && !unlink($path)) {
            FileWrite::raise('شکست حذف فایل — file delete failure: ' . $relative, ['path' => $relative]);
        }
    }

    /** ساخت دایرکتوری بازگشتی درون ریشهٔ مجاز. */
    public function ensureDirectory(string $relative): void
    {
        $path = $this->safePath($relative);
        if (!is_dir($path) && !@mkdir($path, 0777, true) && !is_dir($path)) {
            FileWrite::raise('شکست ساخت دایرکتوری — mkdir failure: ' . $relative, ['path' => $relative]);
        }
    }

    /** @return list<string> فایل‌های مستقیم دایرکتوری (مرتب) */
    public function listFiles(string $relative = ''): array
    {
        $path = $this->safePath($relative);
        if (!is_dir($path)) {
            FileNotFound::raise('دایرکتوری یافت نشد — directory not found: ' . $relative, ['path' => $relative]);
        }
        $files = [];
        foreach (scandir($path) ?: [] as $entry) {
            if ($entry !== '.' && $entry !== '..' && is_file($path . '/' . $entry)) {
                $files[] = $entry;
            }
        }
        sort($files);

        return $files;
    }
}
