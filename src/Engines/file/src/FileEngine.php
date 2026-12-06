<?php

declare(strict_types=1);

namespace Tavaan\Engines\File;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\File\Exceptions\FileEngineException;
use Tavaan\Exception\Infrastructure\FileNotFound;
use Tavaan\Exception\Infrastructure\PathTraversal;

/**
 * موتور ۶ — File: ورودی/خروجی امن فایل (layer 1، phase 50، group io).
 *
 * حل مسیر امن به PathGuard سپرده شده است: مسیرهای نسبی درون ریشهٔ مجاز
 * می‌مانند و سیم‌لینک‌های فرار با realpath رد می‌شوند. نوشتن اتمیک است
 * (tmp در همان دایرکتوری + rename + بازبینی realpath) و شکست سکوتی ممنون.
 * وابستگی: engine.config (کارخانه فایل پیکربندی ایستا می‌خواند).
 */
final class FileEngine extends AbstractEngine
{
    private string $root;
    private ?PathGuard $guard = null;

    /**
     * @param int<0, 0777> $dirMode
     */
    public function __construct(
        ?string $root = null,
        private readonly int $dirMode = 0755,
        private readonly bool $allowSymlinks = false,
    ) {
        $this->root = $root ?? sys_get_temp_dir() . '/tavaan-file';
    }

    protected function doBoot(): void
    {
        if (!is_dir($this->root)) {
            if (!@mkdir($this->root, $this->dirMode, true) && !is_dir($this->root)) {
                FileEngineException::raise('شکست ساخت ریشه — root mkdir failure: ' . $this->root, ['root' => $this->root]);
            }
        }
        $real = realpath($this->root);
        if ($real === false || !is_dir($real)) {
            FileEngineException::raise('ریشهٔ مجاز قابل دسترس نیست — root not accessible: ' . $this->root, ['root' => $this->root]);
        }
        $this->root = rtrim($real, '/');
    }

    protected function doShutdown(): void
    {
        // بدون عارضهٔ جانبی — فایل‌ها روی دیسک می‌مانند.
    }

    protected function isHealthyCheck(): bool
    {
        return is_dir($this->root);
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

    /** تنظیم ریشهٔ مجاز (می‌توان پیش از بوت فراخواند). */
    public function useRoot(string $root): void
    {
        if (!is_dir($root)) {
            @mkdir($root, $this->dirMode, true);
        }
        $real = realpath($root);
        if ($real === false) {
            FileEngineException::raise('ریشهٔ مجاز قابل ساخت نیست — root not creatable: ' . $root, ['root' => $root]);
        }
        $this->root = rtrim($real, '/');
        $this->guard = null;
    }

    public function root(): string
    {
        return $this->root;
    }

    public function allowSymlinks(): bool
    {
        return $this->allowSymlinks;
    }

    /** حل مسیر امن؛ خروج از ریشه یا سیم‌لینکِ فرار = PathTraversal. */
    public function safePath(string $relative): string
    {
        return $this->guard()->safePath($relative);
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
            FileEngineException::raise('شکست خواندن فایل — file read failure: ' . $relative, ['path' => $relative]);
        }

        return $content;
    }

    /** نوشتن اتمیک: tmp در همان دایرکتوری + rename + بازبینی realpath. */
    public function write(string $relative, string $content): void
    {
        $path = $this->safePath($relative);
        $this->ensureDirectory(dirname($relative));
        $tmp = dirname($path) . '/.' . bin2hex(random_bytes(8)) . '.tmp';
        if (file_put_contents($tmp, $content) === false) {
            @unlink($tmp);
            FileEngineException::raise('شکست نوشتن فایل — file write failure: ' . $relative, ['path' => $relative]);
        }
        if (!rename($tmp, $path)) {
            @unlink($tmp);
            FileEngineException::raise('شکست انتقال فایل — file rename failure: ' . $relative, ['path' => $relative]);
        }
        $this->assertWithinRoot($path, $relative);
    }

    public function append(string $relative, string $content): void
    {
        $path = $this->safePath($relative);
        $this->ensureDirectory(dirname($relative));
        if (file_put_contents($path, $content, \FILE_APPEND) === false) {
            FileEngineException::raise('شکست افزودن به فایل — file append failure: ' . $relative, ['path' => $relative]);
        }
    }

    public function delete(string $relative): void
    {
        $path = $this->safePath($relative);
        if (is_file($path) && !unlink($path)) {
            FileEngineException::raise('شکست حذف فایل — file delete failure: ' . $relative, ['path' => $relative]);
        }
    }

    /** ساخت دایرکتوری بازگشتی درون ریشهٔ مجاز. */
    public function ensureDirectory(string $relative): void
    {
        if ($relative === '' || $relative === '.' || $relative === '/') {
            return;
        }
        $path = $this->safePath($relative);
        if (!is_dir($path) && !@mkdir($path, $this->dirMode, true) && !is_dir($path)) {
            FileEngineException::raise('شکست ساخت دایرکتوری — mkdir failure: ' . $relative, ['path' => $relative]);
        }
    }

    /** @return list<string> فایل‌های مستقیم دایرکتوری (مرتب) */
    public function listFiles(string $relative = ''): array
    {
        $path = $this->safePath($relative);
        if (!is_dir($path)) {
            FileNotFound::raise('دایرکتوری یافت نشد — directory not found: ' . $relative, ['path' => $relative]);
        }
        $entries = scandir($path);
        if ($entries === false) {
            FileEngineException::raise('شکست خواندن دایرکتوری — scandir failure: ' . $relative, ['path' => $relative]);
        }
        $files = [];
        foreach ($entries as $entry) {
            if ($entry !== '.' && $entry !== '..' && is_file($path . '/' . $entry)) {
                $files[] = $entry;
            }
        }
        sort($files);

        return $files;
    }

    private function guard(): PathGuard
    {
        return $this->guard ??= new PathGuard($this->root, $this->allowSymlinks);
    }

    private function assertWithinRoot(string $path, string $relative): void
    {
        $real = realpath($path);
        if ($real === false || !$this->guard()->isWithinRoot($real)) {
            FileEngineException::raise('نوشته خارج ریشه ماند — write escaped root: ' . $relative, ['path' => $relative]);
        }
    }
}
