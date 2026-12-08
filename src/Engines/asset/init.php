<?php

/**
 * Standalone entry point for engine.asset (ساختار جدید.md، بخش ۱۰.۹).
 *
 * در حالت standalone وابستگی واقعی تزریق می‌شود: FileEngine (backend سیستم‌فایل).
 * درون فریمورک (TAVAAN_KERNEL_ACTIVE) بی‌اثر است.
 */

declare(strict_types=1);

namespace Tavaan\Engines\Asset;

if (\defined('TAVAAN_KERNEL_ACTIVE') && \TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}

\spl_autoload_register(static function (string $class): void {
    $prefix = 'Tavaan\\Engines\\Asset\\';
    if (!\str_starts_with($class, $prefix)) {
        return;
    }
    $rest = \str_replace('\\', '/', \substr($class, \strlen($prefix)));
    foreach (['src', 'contracts'] as $sub) {
        $path = __DIR__ . '/' . $sub . '/' . $rest . '.php';
        if (\is_file($path)) {
            require $path;

            return;
        }
    }
});

// مسیر standalone: FileEngine محلی تزریق می‌شود.
$file = new \Tavaan\Engines\File\FileEngine();

return new AssetEngine($file, new AssetConfig());
