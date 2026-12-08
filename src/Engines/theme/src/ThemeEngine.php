<?php

declare(strict_types=1);

namespace Tavaan\Engines\Theme;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\View\ViewEngine;
use Tavaan\Exception\Infrastructure\PathTraversal;
use Tavaan\Exception\Theme\ViewNotFound;

/**
 * موتور ۴۳ — Theme: تم با ارث‌بری (phase 550، presentation).
 *
 * تم فعال + تم والد + زنجیرهٔ fallback (فعال → والد → پیش‌فرض).
 *
 * HIGH (گروه ۷b): FileEngine تزریق می‌شود — addThemePath دایرکتوری تم را ثبت
 * می‌کند و resolve ابتدا از دیسک (PathGuard، رد تزریق مسیر) می‌خواند، سپس
 * رجتری درون‌حافظه‌ای، سپس زنجیرهٔ fallback. اگر View تزریق شده باشد، use()
 * مسیر تم را به View::addPath واگذار می‌کند (حل قالب per-theme).
 *
 * وابستگی: engine.file (real DI) + engine.view (اگر تزریق شود).
 */
final class ThemeEngine extends AbstractEngine
{
    private string $active = 'default';
    private string $parent = '';

    /** @var array<string, array<string, string>> تم → نام نما → قالب (درون‌حافظه‌ای) */
    private array $views = [];

    /** @var array<string, string> تم → دایرکتوری ریشه (برای loadFromFile) */
    private array $themePaths = [];

    public function __construct(
        private readonly FileEngine $file,
        private readonly ?ViewEngine $view = null,
    ) {
    }

    /** فعال‌سازی تم + والد اختیاری؛ اگر View تزریق شده باشد، مسیر تم ثبت می‌شود. */
    public function use(string $theme, string $parent = ''): void
    {
        $this->active = $theme;
        $this->parent = $parent;
        if ($this->view !== null && isset($this->themePaths[$theme])) {
            $this->view->addPath($theme, $this->themePaths[$theme]);
        }
    }

    public function active(): string
    {
        return $this->active;
    }

    /** ثبت قالب درون‌حافظه‌ای برای یک تم. */
    public function addView(string $theme, string $name, string $template): void
    {
        $this->views[$theme][$name] = $template;
    }

    /** ثبت دایرکتوری فایلسیستمی برای یک تم (resolve از دیسک با PathGuard). */
    public function addThemePath(string $theme, string $dir): void
    {
        $this->themePaths[$theme] = rtrim($dir, '/');
        if ($this->view !== null) {
            $this->view->addPath($theme, $this->themePaths[$theme]);
        }
    }

    /**
     * حل قالب نما: دیسک تم فعال → رجستر فعال → والد → پیش‌فرض → شکست = ViewNotFound.
     * نام نما پیش از دسترسی دیسک اعتبارسنجی می‌شود (رد `..`/مطلق → PathTraversal).
     */
    public function resolve(string $name): string
    {
        $this->assertSafeViewName($name);
        $fromDisk = $this->loadFromDisk($this->active, $name);
        if ($fromDisk !== null) {
            return $fromDisk;
        }
        if (isset($this->views[$this->active][$name])) {
            return $this->views[$this->active][$name];
        }
        if ($this->parent !== '' && isset($this->views[$this->parent][$name])) {
            return $this->views[$this->parent][$name];
        }
        if (isset($this->views['default'][$name])) {
            return $this->views['default'][$name];
        }
        ViewNotFound::raise('قالب تم یافت نشد — theme view not found: ' . $name, ['theme' => $this->active, 'view' => $name]);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.theme',
            version: '0.1.0',
            name: 'Theme',
            persianName: 'تم',
            layer: 2,
            phase: 550,
            group: 'presentation',
            dependsOn: ['engine.file', 'engine.view'],
        );
    }

    // --- کمکی (private) ---

    /** اعتبارسنجی نام نما: رد `..` یا مسیر مطلق → PathTraversal (defense-in-depth). */
    private function assertSafeViewName(string $name): void
    {
        if (str_contains($name, '..') || str_starts_with($name, '/') || str_starts_with($name, '\\')) {
            PathTraversal::raise('نام نما مخبر است — unsafe view name: ' . $name, ['view' => $name]);
        }
    }

    /** بارگذاری قالب از دیسک تم اگر مسیر تم ثبت‌شده باشد (PathGuard-controlled). */
    private function loadFromDisk(string $theme, string $name): ?string
    {
        if (!isset($this->themePaths[$theme])) {
            return null;
        }
        $relative = $this->themePaths[$theme] . '/' . $name . '.tpl';
        if (!$this->file->exists($relative)) {
            return null;
        }

        return $this->file->read($relative); // PathTraversal / FileNotFound در اینجا پرتاب می‌شود
    }
}
