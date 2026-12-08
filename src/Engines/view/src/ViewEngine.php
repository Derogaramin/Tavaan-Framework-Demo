<?php

declare(strict_types=1);

namespace Tavaan\Engines\View;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\TemplateCompiler\TemplateCompilerEngine;
use Tavaan\Exception\Configuration\ConfigInvalid;
use Tavaan\Exception\Infrastructure\PathTraversal;
use Tavaan\Exception\Theme\ViewNotFound;

/**
 * موتور ۴۲ — View: نما (phase 540، presentation).
 *
 * ثبت قالب‌ها درون‌حافظه‌ای + رندر با کامپایلر؛ نمای غایب = ViewNotFound.
 *
 * HIGH (گروه ۷b): کارخانهٔ صفرآرگومان شکسته (TypeError) اصلاح شد — ViewEngine
 * همواره با TemplateCompilerEngine ساخته می‌شود. سرویس‌های هاب:
 *  - share(array): دادهٔ مشترک در هر رندر ادغام می‌شود.
 *  - make(name,data): ViewSnapshot رندر معوق.
 *  - addPath(namespace,dir): ثبت namespace فایلسیستمی قالب‌ها از دیسک (FileEngine
 *    اختیاری؛ PathGuard traversal protection). اگر File تزریق نشده باشد،
 *    addPath استثنای پیکربندی می‌دهد.
 *
 * وابستگی: engine.template-compiler (real DI) + engine.file (اگر addPath استفاده شود).
 */
final class ViewEngine extends AbstractEngine
{
    /** @var array<string, string> نام نما → قالب */
    private array $views = [];

    /** @var array<string, mixed> دادهٔ مشترک هر رندر */
    private array $shared = [];

    /** @var array<string, string> namespace → دایرکتوری ریشه (برای loadFromFile) */
    private array $paths = [];

    public function __construct(
        private readonly TemplateCompilerEngine $compiler,
        private readonly ?FileEngine $file = null,
    ) {
    }

    public function add(string $name, string $template): void
    {
        $this->views[$name] = $template;
    }

    /** دادهٔ مشترک؛ با دادهٔ اختصاصی هر رندر ادغام می‌شود (اختصاصی برتری دارد). @param array<string, mixed> $data */
    public function share(array $data): void
    {
        $this->shared = [...$this->shared, ...$data];
    }

    /**
     * ثبت namespace فایلسیستمی قالب‌ها. در زمان رندر، نما به‌شکل `ns::name` از دیسک
     * بارگذاری می‌شود (FileEngine::read با PathGuard). نیاز به FileEngine تزریق‌شده.
     */
    public function addPath(string $namespace, string $dir): void
    {
        if ($this->file === null) {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise('addPath نیاز به FileEngine دارد — file not injected', ['namespace' => $namespace]);
        }
        $this->paths[$namespace] = rtrim($dir, '/');
    }

    public function exists(string $name): bool
    {
        return isset($this->views[$name]) || $this->pathViewExists($name);
    }

    /** رندر نما با ادغام دادهٔ مشترک. @param array<string, mixed> $data */
    public function render(string $name, array $data = []): string
    {
        $template = $this->resolveTemplate($name);

        return $this->compiler->render($template, [...$this->shared, ...$data]);
    }

    /** رندر معوق: ViewSnapshot با داده + کامپایلر + shared. @param array<string, mixed> $data */
    public function make(string $name, array $data = []): ViewSnapshot
    {
        return new ViewSnapshot($name, $data, $this->shared, $this->compiler, $this->views);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.view',
            version: '0.1.0',
            name: 'View',
            persianName: 'نما',
            layer: 2,
            phase: 540,
            group: 'presentation',
            dependsOn: ['engine.template-compiler'],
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

    /** حل قالب نما: درون‌حافظه‌ای، سپس namespace فایلسیستمی، وگرنه ViewNotFound. */
    private function resolveTemplate(string $name): string
    {
        $this->assertSafeViewName($name);
        if (isset($this->views[$name])) {
            return $this->views[$name];
        }
        $template = $this->loadFromPath($name);
        if ($template !== null) {
            return $template;
        }
        ViewNotFound::raise('نما یافت نشد — view not found: ' . $name, ['view' => $name]);
    }

    /** بارگذاری قالب از دیسک اگر نام `ns::view` باشد و namespace ثبت‌شده. */
    private function loadFromPath(string $name): ?string
    {
        if ($this->file === null || !str_contains($name, '::')) {
            return null;
        }
        [$namespace, $view] = explode('::', $name, 2);
        if (!isset($this->paths[$namespace])) {
            return null;
        }
        $relative = $this->paths[$namespace] . '/' . $view . '.tpl';

        return $this->file->read($relative); // PathTraversal / FileNotFound در اینجا پرتاب می‌شود
    }

    /** آیا نما در دیسک موجود است (namespace)? */
    private function pathViewExists(string $name): bool
    {
        if ($this->file === null || !str_contains($name, '::')) {
            return false;
        }
        [$namespace, $view] = explode('::', $name, 2);
        if (!isset($this->paths[$namespace])) {
            return false;
        }

        return $this->file->exists($this->paths[$namespace] . '/' . $view . '.tpl');
    }
}
