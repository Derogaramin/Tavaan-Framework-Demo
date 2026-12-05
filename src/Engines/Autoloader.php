<?php

declare(strict_types=1);

namespace Tavaan\Engines;

use Tavaan\Contracts\Kernel\AutoloaderContract;
use Tavaan\Contracts\LifecycleContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Exception\Autoloader\ClassNotFound;
use Tavaan\Exception\Engine\Boot as EngineBoot;
use Tavaan\Exception\Engine\Shutdown as EngineShutdown;

/**
 * موتور ۲ — Autoloader: بارگذار خودکار بومی (layer 0، phase 10، group kernel).
 *
 * بدون Composer (اصل «بدون وابستگی خارجی»)؛ نگاشت PSR-4 بومی + نقشهٔ کلاس.
 * وابستگی: engine.errorhandler.
 */
final class Autoloader implements AutoloaderContract
{
    /** @var array<string, string> نگاشت پیشوند فضای‌نام → دایرکتوری پایه */
    private array $prefixes = [];

    /** @var array<string, string> نقشهٔ صریح کلاس → مسیر فایل */
    private array $classmap = [];

    /** @var list<string> کلاس‌های بارگذاری‌شده از طریق این موتور */
    private array $loaded = [];

    private string $state = LifecycleContract::STATE_NEW;
    private bool $splRegistered = false;

    public function register(): void
    {
        if ($this->state !== LifecycleContract::STATE_NEW && $this->state !== LifecycleContract::STATE_REGISTERED) {
            EngineBoot::raise('register فقط از حالت new مجاز است — register only allowed from new', ['state' => $this->state]);
        }
        $this->state = LifecycleContract::STATE_REGISTERED;
    }

    public function boot(): void
    {
        if ($this->state !== LifecycleContract::STATE_REGISTERED) {
            EngineBoot::raise('بوت بدون register مجاز نیست — boot before register', ['state' => $this->state]);
        }
        if (!$this->splRegistered) {
            spl_autoload_register($this->autoload(...));
            $this->splRegistered = true;
        }
        $this->state = LifecycleContract::STATE_BOOTED;
    }

    public function shutdown(): void
    {
        if ($this->state !== LifecycleContract::STATE_BOOTED) {
            EngineShutdown::raise('خاموشی فقط از حالت booted مجاز است — shutdown only from booted', ['state' => $this->state]);
        }
        if ($this->splRegistered) {
            spl_autoload_unregister($this->autoload(...));
            $this->splRegistered = false;
        }
        $this->state = LifecycleContract::STATE_SHUTDOWN;
    }

    public function isHealthy(): bool
    {
        return $this->state === LifecycleContract::STATE_BOOTED && $this->splRegistered;
    }

    public function state(): string
    {
        return $this->state;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.autoloader',
            version: '0.1.0',
            name: 'Autoloader',
            persianName: 'بارگذار خودکار',
            contract: 'AutoloaderContract',
            layer: 0,
            phase: 10,
            group: 'kernel',
            dependsOn: ['engine.errorhandler'],
        );
    }

    /**
     * افزودن نگاشت PSR-4 (مثلاً 'Tavaan\' → src/).
     */
    public function addPrefix(string $prefix, string $baseDir): void
    {
        $this->prefixes[$prefix] = rtrim($baseDir, '/') . '/';
    }

    /**
     * افزودن کلاس به نقشهٔ صریح.
     */
    public function addClass(string $class, string $file): void
    {
        $this->classmap[$class] = $file;
    }

    /** @return list<string> */
    public function loadedClasses(): array
    {
        return $this->loaded;
    }

    public function isSplRegistered(): bool
    {
        return $this->splRegistered;
    }

    /**
     * حل‌وفصل بارگذاری یک کلاس (هوک spl_autoload).
     */
    private function autoload(string $class): void
    {
        if (class_exists($class, false) || interface_exists($class, false) || trait_exists($class, false)) {
            return;
        }

        // ۱) نقشهٔ صریح
        $file = $this->classmap[$class] ?? null;
        if (is_string($file) && is_file($file)) {
            require $file;
            $this->loaded[] = $class;

            return;
        }

        // ۲) نگاشت PSR-4 بومی
        foreach ($this->prefixes as $prefix => $baseDir) {
            if (str_starts_with($class, $prefix)) {
                $relative = substr($class, strlen($prefix));
                $candidate = $baseDir . str_replace('\\', '/', $relative) . '.php';
                if (is_file($candidate)) {
                    require $candidate;
                    $this->loaded[] = $class;

                    return;
                }
            }
        }
    }

    /**
     * بارگذاری صریح با گزارش خطای نوع‌دار (بدون silent failure).
     *
     * @throws ClassNotFound وقتی کلاس پس از حل‌وفصل موجود نباشد
     */
    public function require(string $class): void
    {
        if (class_exists($class) || interface_exists($class)) {
            return;
        }
        $this->autoload($class);
        if (!class_exists($class) && !interface_exists($class) && !trait_exists($class)) {
            ClassNotFound::raise(
                'کلاس پس از جست‌وجوی نگاشت‌ها یافت نشد — class not found: ' . $class,
                ['class' => $class, 'prefixes' => array_keys($this->prefixes)],
            );
        }
    }
}
