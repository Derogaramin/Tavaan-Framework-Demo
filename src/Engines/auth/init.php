<?php

/**
 * Standalone entry point for engine.auth (ساختار جدید.md، بخش ۱۰.۹).
 *
 * در حالت standalone وابستگی‌های واقعی تزریق می‌شوند: PasswordEngine،
 * SessionEngine (با CacheEngine + SessionConfig)، RateLimitEngine (با CacheEngine)
 * و LockoutPolicy پیش‌فرض. درون فریمورک (TAVAAN_KERNEL_ACTIVE) بی‌اثر است و ظرف
 * واقعی این وابستگی‌ها را از Container می‌بندد.
 */

declare(strict_types=1);

namespace Tavaan\Engines\Auth;

if (\defined('TAVAAN_KERNEL_ACTIVE') && \TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}

\spl_autoload_register(static function (string $class): void {
    $prefix = 'Tavaan\\Engines\\Auth\\';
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

// مسیر standalone: وابستگی‌های واقعی محلی ساخته می‌شوند.
$cache = new \Tavaan\Engines\CacheEngine();
$password = new \Tavaan\Engines\Password\PasswordEngine();
$session = new \Tavaan\Engines\Session\SessionEngine(
    $cache,
    new \Tavaan\Engines\Session\SessionConfig(),
);
$rateLimit = new \Tavaan\Engines\RateLimit\RateLimitEngine($cache);

return new AuthEngine($password, $session, $rateLimit, new LockoutPolicy());
