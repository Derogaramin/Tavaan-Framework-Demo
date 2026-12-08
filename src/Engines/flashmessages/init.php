<?php

/**
 * Standalone entry point for engine.flash-messages (ساختار جدید.md، بخش ۱۰.۹).
 *
 * در حالت standalone وابستگی واقعی تزریق می‌شود: SessionEngine (backend بار پیام‌ها).
 * درون فریمورک (TAVAAN_KERNEL_ACTIVE) بی‌اثر است.
 */

declare(strict_types=1);

namespace Tavaan\Engines\FlashMessages;

if (\defined('TAVAAN_KERNEL_ACTIVE') && \TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}

\spl_autoload_register(static function (string $class): void {
    $prefix = 'Tavaan\\Engines\\FlashMessages\\';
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

// مسیر standalone: CacheEngine + SessionEngine محلی تزریق می‌شود.
$cache = new \Tavaan\Engines\CacheEngine();
$session = new \Tavaan\Engines\Session\SessionEngine($cache, new \Tavaan\Engines\Session\SessionConfig());

return new FlashMessagesEngine($session);
