<?php

/**
 * Standalone entry point for engine.security-monitor (ساختار جدید.md، بخش ۱۰.۹).
 *
 * در حالت standalone وابستگی واقعی تزریق می‌شود: ConfigEngine محلی. درون فریمورک
 * (TAVAAN_KERNEL_ACTIVE) بی‌اثر است؛ ظرف واقعی Cache/Logger/Clock را می‌بندد.
 */

declare(strict_types=1);

namespace Tavaan\Engines\SecurityMonitor;

if (\defined('TAVAAN_KERNEL_ACTIVE') && \TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}

\spl_autoload_register(static function (string $class): void {
    $prefix = 'Tavaan\\Engines\\SecurityMonitor\\';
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

// مسیر standalone: ConfigEngine محلی (آستانه/پنجره از پیش‌فرض‌های پیکربندی).
$config = new \Tavaan\Engines\Config();

return new SecurityMonitorEngine($config);
