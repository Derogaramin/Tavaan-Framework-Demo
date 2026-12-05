<?php

declare(strict_types=1);

namespace Tavaan\Engines\Uuid;

// ─── ۱) Framework Context Guard ─────────────────────────────────────────
if (\defined('TAVAAN_KERNEL_ACTIVE') && \TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}

// ─── ۲) ثبت Autoloader اختصاصی ───────────────────────────────────────────
\spl_autoload_register(static function (string $class): void {
    $prefix = 'Tavaan\\Engines\\Uuid\\';
    if (!\str_starts_with($class, $prefix)) {
        return;
    }
    $rest = \str_replace('\\', '/', \substr($class, \strlen($prefix)));
    foreach (['src', 'contracts', 'exceptions'] as $sub) {
        $path = __DIR__ . '/' . $sub . '/' . $rest . '.php';
        if (\is_file($path)) {
            require $path;
            return;
        }
    }
});

// ─── ۳) حل قرارداد پایه ──────────────────────────────────────────────────
(function (): void {
    if (\interface_exists('Tavaan\\Core\\Contracts\\EngineContract')) {
        return;
    }
    $candidates = [__DIR__ . '/../../../Core/Contracts', \getcwd() . '/src/Core/Contracts', __DIR__ . '/contracts/base'];
    foreach ($candidates as $dir) {
        if (\is_dir($dir)) {
            \spl_autoload_register(static function (string $class) use ($dir): void {
                $prefix = 'Tavaan\\Core\\Contracts\\';
                if (!\str_starts_with($class, $prefix)) {
                    return;
                }
                $rel = \str_replace('\\', '/', \substr($class, \strlen($prefix)));
                $path = $dir . '/' . $rel . '.php';
                if (\is_file($path)) {
                    require $path;
                }
            });
            return;
        }
    }
    throw new \RuntimeException('engine.uuid: base contract not found');
})();

// ─── ۴) بررسی وابستگی‌های مانیفست ──────────────────────────────────────────
(function (): void {
    $manifest = \json_decode((string) \file_get_contents(__DIR__ . '/engine.json'), true);
    $declared = \array_merge($manifest['depends_on'] ?? [], $manifest['uses_engines'] ?? []);
    $missing = [];
    foreach (\array_unique($declared) as $id) {
        if (\class_exists('Tavaan\\Standalone\\Registry') && !\Tavaan\Standalone\Registry::has($id)) {
            $missing[] = $id;
        }
    }
    if ($missing !== []) {
        throw new \RuntimeException('engine.uuid: missing dependencies → ' . \implode(', ', $missing));
    }
})();

// ─── ۵) ساخت و بازگشت نمونه ──────────────────────────────────────────────
return new UuidEngine();
