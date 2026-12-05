<?php

/**
 * Standalone entry point for engine.clock (ساختار جدید.md، بخش ۱۰.۹).
 *
 * رفتار:
 *   - درون فریمورک (TAVAAN_KERNEL_ACTIVE=true): بی‌اثر، return null.
 *   - مستقل: نمونهٔ آمادهٔ ClockEngine برمی‌گرداند.
 */

declare(strict_types=1);

namespace Tavaan\Engines\Clock;

// ─── ۱) Framework Context Guard ─────────────────────────────────────────
if (\defined('TAVAAN_KERNEL_ACTIVE') && \TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}

// ─── ۲) ثبت Autoloader اختصاصی موتور ──────────────────────────────────────
\spl_autoload_register(static function (string $class): void {
    $prefix = 'Tavaan\\Engines\\Clock\\';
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

// ─── ۳) ساخت و بازگشت نمونهٔ آماده ─────────────────────────────────────────
return new ClockEngine();
