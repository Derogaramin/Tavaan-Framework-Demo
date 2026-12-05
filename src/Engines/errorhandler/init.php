<?php

/**
 * Standalone entry point for engine.errorhandler (ساختار جدید.md، بخش ۱۰.۹).
 *
 * رفتار:
 *   - درون فریمورک (TAVAAN_KERNEL_ACTIVE=true): بی‌اثر، return null.
 *   - مستقل: نمونهٔ آمادهٔ ErrorHandler برمی‌گرداند.
 *   - وابستگی غایب: MissingDependencyException با لیست کامل.
 */

declare(strict_types=1);

namespace Tavaan\Engines\ErrorHandler;

// ─── ۱) Framework Context Guard ─────────────────────────────────────────
if (\defined('TAVAAN_KERNEL_ACTIVE') && \TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}

// ─── ۲) ثبت Autoloader اختصاصی موتور ──────────────────────────────────────
\spl_autoload_register(static function (string $class): void {
    $prefix = 'Tavaan\\Engines\\ErrorHandler\\';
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

// ─── ۳) حل قراردادهای پایه از مسیرهای کاندید ───────────────────────────────
(function (): void {
    if (\interface_exists('Tavaan\\Core\\Contracts\\Kernel\\ErrorhandlerContract')) {
        return; // درون پروژهٔ Tavaan یا بارگذاری‌شده
    }
    $candidates = [
        __DIR__ . '/../../../Core/Contracts',          // درون فریمورک (src/Core/Contracts)
        \getcwd() . '/src/Core/Contracts',             // پروژهٔ میزبان
        __DIR__ . '/contracts/base',                   // همراه جزء (fallback)
    ];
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
    throw new \RuntimeException(
        'engine.errorhandler: base contract Tavaan\\Core\\Contracts\\Kernel\\ErrorhandlerContract '
        . 'not found in any candidate path.'
    );
})();

// ─── ۴) بررسی وابستگی‌های مانیفست ──────────────────────────────────────────
(function (): void {
    $manifest = \json_decode((string) \file_get_contents(__DIR__ . '/engine.json'), true);
    $declared = \array_merge(
        $manifest['depends_on'] ?? [],
        $manifest['uses_engines'] ?? [],
        $manifest['uses_plugins'] ?? [],
        $manifest['uses_modules'] ?? [],
        $manifest['uses_services'] ?? [],
        $manifest['includes_engines'] ?? [],
        $manifest['includes_plugins'] ?? [],
        $manifest['includes_modules'] ?? [],
        $manifest['includes_services'] ?? [],
    );
    if (isset($manifest['extends'])) {
        $declared[] = $manifest['extends'];
    }
    $missing = [];
    foreach (\array_unique($declared) as $dependencyId) {
        if (\class_exists('Tavaan\\Standalone\\Registry') && !\Tavaan\Standalone\Registry::has($dependencyId)) {
            $missing[] = $dependencyId;
        }
    }
    if ($missing !== []) {
        throw new \RuntimeException(
            'engine.errorhandler: missing dependencies → ' . \implode(', ', $missing)
        );
    }
})();

// ─── ۵) ساخت و بازگشت نمونهٔ آماده ─────────────────────────────────────────
$options = require __DIR__ . '/config/defaults.php';
return new ErrorHandler(ErrorHandlerOptions::fromArray($options));
