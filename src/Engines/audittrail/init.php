<?php

/**
 * Standalone entry point for engine.audit-trail (ساختار جدید.md، بخش ۱۰.۹).
 *
 * در حالت standalone وابستگی‌های واقعی تزریق می‌شوند: HashingEngine (هش زنجیره)
 * و ClockEngine (مهر زمان قطعی). Redactor پیش‌فرض برای پنهان‌کردن بار حساس.
 * درون فریمورک (TAVAAN_KERNEL_ACTIVE) بی‌اثر است.
 */

declare(strict_types=1);

namespace Tavaan\Engines\AuditTrail;

if (\defined('TAVAAN_KERNEL_ACTIVE') && \TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}

\spl_autoload_register(static function (string $class): void {
    $prefix = 'Tavaan\\Engines\\AuditTrail\\';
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

// مسیر standalone: HashingEngine + ClockEngine محلی + Redactor پیش‌فرض.
$hashing = new \Tavaan\Engines\Hashing\HashingEngine();
$clock = new \Tavaan\Engines\Clock\ClockEngine();

return new AuditTrailEngine($hashing, $clock, null, null, null, new Redactor());
