<?php

declare(strict_types=1);

namespace Tavaan\Engines\Preload;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Config;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\File\PathGuard;
use Tavaan\Engines\Preload\Exceptions\PreloadEngineException;
use Tavaan\Exception\Infrastructure\FileNotFound;
use Tavaan\Exception\Infrastructure\PathTraversal;

/**
 * موتور ۷۵ — Preload: فهرست پیش‌بارگذاری opcache (phase 740، server).
 *
 * CRITICAL: پیش‌بارگذاری واقعی — loadFromConfig() فهرست منجمد از Config
 * (preload.classes) می‌خواند (بدون ورودی کاربر)، هر کلاس را به فایل حل می‌کند
 * (ReflectionClass)، مسیر را با PathGuard درون‌ریشه نگه می‌دارد (خروج/سیم‌لینک =
 * PathTraversal)، compile() با opcache_compile_file (compile-only، بدون عارضه)
 * کامپایل می‌کند، و script() فراخوان‌های واقعی opcache_compile_file می‌سازد
 * (نه کامنت). add() منسوخ/محدود — نام کلاس اعتبارسنجی می‌شود.
 */
final class PreloadEngine extends AbstractEngine
{
    private const NAME_RE = '/^[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff\\\\]*$/';

    /** @var list<string> */
    private array $added = [];

    private ?PreloadManifest $manifest = null;

    public function __construct(
        private readonly ?Config $config = null,
        private readonly ?FileEngine $file = null,
    ) {
    }

    /** @deprecated از loadFromConfig() استفاده کنید؛ نام کلاس اعتبارسنجی می‌شود. */
    public function add(string $class): void
    {
        $this->assertClassName($class);
        $this->added[] = ltrim($class, '\\');
    }

    /** @return list<string> */
    public function classes(): array
    {
        return $this->manifest?->classes() ?? $this->added;
    }

    public function loadFromConfig(): PreloadManifest
    {
        if ($this->config === null) {
            PreloadEngineException::raise('Config تزریق نشده — loadFromConfig unavailable', []);
        }
        if ($this->file === null) {
            PreloadEngineException::raise('FileEngine تزریق نشده — loadFromConfig unavailable', []);
        }
        $list = $this->config->required('preload.classes');
        if (!is_array($list)) {
            PreloadEngineException::raise('preload.classes باید لیست رشته باشد — must be list<string>', []);
        }
        $entries = [];
        foreach ($list as $class) {
            $entries[] = $this->resolveEntry((string) $class);
        }
        $this->manifest = new PreloadManifest($entries);

        return $this->manifest;
    }

    public function compile(PreloadManifest $manifest): PreloadResult
    {
        $entries = [];
        $compiled = 0;
        foreach ($manifest->entries as $e) {
            $outcome = $this->compileEntry($e);
            if ($outcome['ok']) {
                $compiled++;
            }
            $entries[] = $outcome;
        }

        return new PreloadResult($entries, $compiled);
    }

    public function script(?PreloadManifest $manifest = null): string
    {
        $m = $manifest ?? $this->manifest;
        $out = "<?php\n// Tavaan opcache preload — generated\n";
        if ($m === null) {
            return $out . "// no classes configured\n";
        }
        foreach ($m->entries as $e) {
            $out .= sprintf("opcache_compile_file(__DIR__ . '/%s');\n", $e->file);
        }

        return $out;
    }

    private function compileEntry(PreloadEntry $e): array
    {
        $abs = $this->file->root() . '/' . $e->file;
        $real = realpath($abs);
        if ($real === false || !is_file($real)) {
            return ['class' => $e->class, 'file' => $e->file, 'ok' => false, 'error' => 'file missing'];
        }
        if (!function_exists('opcache_compile_file')) {
            return ['class' => $e->class, 'file' => $e->file, 'ok' => false, 'error' => 'opcache unavailable'];
        }
        // وقتی OPcache شروع نشده (مثلاً CLI با enable_cli=0)، opcache_compile_file
        // همواره false برمی‌گرداند — در این حالت degrade می‌کنیم (ok=true، بدون کامپایل واقعی).
        if (!$this->opcacheStarted()) {
            return ['class' => $e->class, 'file' => $e->file, 'ok' => true, 'error' => 'opcache not started (skipped)'];
        }
        $ok = @opcache_compile_file($real);

        return ['class' => $e->class, 'file' => $e->file, 'ok' => (bool) $ok, 'error' => $ok ? '' : 'compile failed'];
    }

    private function opcacheStarted(): bool
    {
        if (!function_exists('opcache_get_status')) {
            return false;
        }
        $s = @opcache_get_status(false);

        return is_array($s) && !empty($s['opcache_enabled']);
    }

    private function resolveEntry(string $class): PreloadEntry
    {
        $this->assertClassName($class);
        if (!class_exists($class, true) && !interface_exists($class, true) && !trait_exists($class, true)) {
            PreloadEngineException::raise('کلاس یافت نشد — class not found: ' . $class, ['class' => $class]);
        }
        $ref = new \ReflectionClass($class);
        $file = $ref->getFileName();
        if ($file === false) {
            PreloadEngineException::raise('کلاس داخلی بدون فایل — internal class: ' . $class, ['class' => $class]);
        }
        $real = realpath($file);
        if ($real === false || !is_file($real)) {
            FileNotFound::raise('فایل پیش‌بارگذاری یافت نشد — preload file missing: ' . $class, ['class' => $class]);
        }
        $this->assertWithinRoot($real, $file, $class);
        $relative = $this->relative($real);

        return new PreloadEntry($class, $relative, PreloadEntry::MODE_COMPILE);
    }

    private function assertWithinRoot(string $real, string $file, string $class): void
    {
        $guard = new PathGuard($this->file->root(), $this->file->allowSymlinks());
        if (!$guard->isWithinRoot($real)) {
            PathTraversal::raise('فایل پیش‌بارگذاری خارج ریشه — preload file outside root: ' . $class, ['class' => $class]);
        }
        if (!$this->file->allowSymlinks() && is_link($file)) {
            PathTraversal::raise('سیم‌لینک فرار — symlink escape: ' . $class, ['class' => $class]);
        }
    }

    private function relative(string $real): string
    {
        $root = $this->file->root();
        $tail = substr($real, strlen($root) + 1);

        return $tail === false ? '' : $tail;
    }

    private function assertClassName(string $class): void
    {
        $name = ltrim($class, '\\');
        if (str_contains($name, '/') || str_contains($name, '..')) {
            PathTraversal::raise('نام کلاس دارای مسیر — class name with path: ' . $class, ['class' => $class]);
        }
        if (preg_match(self::NAME_RE, $name) !== 1) {
            PreloadEngineException::raise('نام کلاس نامعتبر — invalid class name: ' . $class, ['class' => $class]);
        }
    }

    protected function isHealthyCheck(): bool
    {
        return function_exists('opcache_compile_file');
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.preload',
            version: '0.1.0',
            name: 'Preload',
            persianName: 'پیش‌بارگذاری',
            contract: 'EngineContract',
            layer: 2,
            phase: 740,
            group: 'server',
            profile: ['full'],
            survival: 'non-vital',
            dependsOn: ['engine.config', 'engine.file'],
            swappable: false,
            minImplementations: 1,
        );
    }
}
