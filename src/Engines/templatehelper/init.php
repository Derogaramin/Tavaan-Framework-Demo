<?php

/**
 * Standalone entry point for engine.template-helper (ساختار جدید.md، بخش ۱۰.۹).
 *
 * در حالت standalone وابستگی واقعی تزریق می‌شود: CsrfEngine (الزامی).
 * helper‌های url/asset/trans در standalone بدون موتور متناظر می‌مانند (اختیاری).
 * درون فریمورک (TAVAAN_KERNEL_ACTIVE) بی‌اثر است.
 */

declare(strict_types=1);

namespace Tavaan\Engines\TemplateHelper;

if (\defined('TAVAAN_KERNEL_ACTIVE') && \TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}

\spl_autoload_register(static function (string $class): void {
    $prefix = 'Tavaan\\Engines\\TemplateHelper\\';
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

// مسیر standalone: CsrfEngine (Session + Clock) تزریق می‌شود.
$csrf = new \Tavaan\Engines\Csrf\CsrfEngine(
    new \Tavaan\Engines\Session\SessionEngine(
        new \Tavaan\Engines\CacheEngine(),
        new \Tavaan\Engines\Session\SessionConfig(),
    ),
    new \Tavaan\Engines\Clock\ClockEngine(),
);

return new TemplateHelperEngine($csrf);
