<?php

/**
 * Standalone entry point for engine.session.file-driver (ساختار جدید.md، بخش ۱۰.۹).
 *
 * در حالت standalone وابستگی‌های واقعی تزریق می‌شوند: SessionEngine (با
 * CacheEngine) و FileEngine محلی. EncryptionEngine اختیاری است (در standalone
 * بدون رمزنگاری درجا؛ ظرف واقعی آن را از Secret تزریق می‌کند). درون فریمورک
 * (TAVAAN_KERNEL_ACTIVE) بی‌اثر است.
 */

declare(strict_types=1);

namespace Tavaan\Engines\FileSessionDriver;

if (\defined('TAVAAN_KERNEL_ACTIVE') && \TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}

\spl_autoload_register(static function (string $class): void {
    $prefix = 'Tavaan\\Engines\\FileSessionDriver\\';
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

// مسیر standalone: SessionEngine (Cache-backed) + FileEngine محلی.
$cache = new \Tavaan\Engines\CacheEngine();
$session = new \Tavaan\Engines\Session\SessionEngine($cache);
$file = new \Tavaan\Engines\File\FileEngine();

return new FileSessionDriverEngine($session, $file);
