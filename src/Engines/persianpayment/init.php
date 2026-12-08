<?php

/**
 * Standalone entry point for engine.persian-payment (ساختار جدید.md، بخش ۱۰.۹).
 */

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

if (\defined('TAVAAN_KERNEL_ACTIVE') && \TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}

\spl_autoload_register(static function (string $class): void {
    $prefix = 'Tavaan\\Engines\\PersianPayment\\';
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

return PersianPaymentEngineFactory::create(
    new \Tavaan\Engines\HttpClient\HttpClientEngine(),
    new \Tavaan\Engines\Clock\ClockEngine(),
    new \Tavaan\Engines\Hashing\HashingEngine(),
    new \Tavaan\Engines\Secret\SecretEngine(),
    [],
);
