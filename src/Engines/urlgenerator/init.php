<?php

/**
 * Standalone entry point for engine.url-generator (ساختار جدید.md، بخش ۱۰.۹).
 */

declare(strict_types=1);

namespace Tavaan\Engines\UrlGenerator;

if (\defined('TAVAAN_KERNEL_ACTIVE') && \TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}

\spl_autoload_register(static function (string $class): void {
    $prefix = 'Tavaan\\Engines\\UrlGenerator\\';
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

return new UrlGeneratorEngine();
