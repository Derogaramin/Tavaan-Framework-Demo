<?php

declare(strict_types=1);

namespace Tavaan\Engines\Asset;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Exception\Infrastructure\PathTraversal;

/**
 * موتور ۴۴ — Asset: دارایی نسخه‌دار امن (phase 560، presentation).
 *
 * مهارها (HIGH/MEDIUM):
 *  - assertSafeRelative: رد قطعه‌های '..' (تزریق مسیر URL) + rawurlencode هر قطعه.
 *  - stream-hash: md5_file روی safePath (بدون بارگذاری کل فایل در حافظه) + کش درخواست.
 *  - فایل مفقود: ?v= مهر زمانی (time) — نه 'dev' پایدار (جلوگیری از کش ۴۰۴).
 *  - cdn(): نشانی مطلق CDN اگر cdnBase پیکربندی شده.
 * وابستگی: engine.file (real DI).
 */
final class AssetEngine extends AbstractEngine
{
    public function __construct(
        private readonly FileEngine $file,
        private readonly AssetConfig $config = new AssetConfig(),
    ) {
    }

    /** URL دارایی با نسخهٔ هش‌محتوا (یا مهر زمانی اگر مفقود). */
    public function url(string $relativePath): string
    {
        $safe = $this->assertSafeRelative($relativePath);

        return $this->config->baseUri . ltrim($safe, '/') . '?v=' . $this->version($relativePath);
    }

    /**
     * نسخهٔ دارایی: هش ۸ نویسه‌ای یا مهر زمانی اگر مفقود.
     * بدون کش درخواست: md5_file جریانی است و کش، تشخیص تغییر محتوا را در همان
     * درخواست می‌شکند (تست تغییر محتوا). بازمحاسبه هر بار سبک است.
     */
    public function version(string $relativePath): string
    {
        if (!$this->file->exists($relativePath)) {
            return (string) time();
        }
        $hash = md5_file($this->file->safePath($relativePath));

        return $hash === false ? (string) time() : substr($hash, 0, 8);
    }

    /** مسیر امن سیستم‌فایل (واگذاری به FileEngine::safePath). */
    public function path(string $relativePath): string
    {
        $this->assertSafeRelative($relativePath);

        return $this->file->safePath($relativePath);
    }

    public function exists(string $relativePath): bool
    {
        $this->assertSafeRelative($relativePath);

        return $this->file->exists($relativePath);
    }

    /** نشانی مطلق CDN اگر cdnBase پیکربندی شده، وگرنه url() نسبی. */
    public function cdn(string $relativePath): string
    {
        $safe = $this->assertSafeRelative($relativePath);
        if ($this->config->cdnBase !== null && $this->config->cdnBase !== '') {
            return rtrim($this->config->cdnBase, '/') . '/' . ltrim($safe, '/') . '?v=' . $this->version($relativePath);
        }

        return $this->url($relativePath);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.asset',
            version: '0.1.0',
            name: 'Asset',
            persianName: 'دارایی',
            layer: 2,
            phase: 560,
            group: 'presentation',
            dependsOn: ['engine.file'],
        );
    }

    // --- مهار (private) ---

    /** رد '..' + rawurlencode هر قطعه (حفظ جداکنندهٔ '/'). */
    private function assertSafeRelative(string $relative): string
    {
        $relative = ltrim($relative, '/');
        if ($relative === '') {
            PathTraversal::raise('مسیر دارایی خالی — empty asset path', ['path' => $relative]);
        }
        $segments = explode('/', $relative);
        $safe = [];
        foreach ($segments as $segment) {
            if ($segment === '..' || $segment === '.') {
                PathTraversal::raise('خروج از ریشهٔ دارایی — asset path traversal: ' . $relative, ['path' => $relative]);
            }
            $safe[] = rawurlencode($segment);
        }

        return implode('/', $safe);
    }
}
