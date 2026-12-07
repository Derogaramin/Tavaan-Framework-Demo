<?php

/**
 * Standalone entry point for engine.encryption (ساختار جدید.md، بخش ۱۰.۹).
 */

declare(strict_types=1);

namespace Tavaan\Engines\Encryption;

if (\defined('TAVAAN_KERNEL_ACTIVE') && \TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}

\spl_autoload_register(static function (string $class): void {
    $prefix = 'Tavaan\\Engines\\Encryption\\';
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

// مسیر standalone: HashingEngine محلی می‌سازیم (Encryption از HKDF آن استفاده می‌کند).
// استثناهای مرکزی Security\Encryption از فضای‌نام ریشه توسط autoloader فریمورک
// هنگام اجرای درون‌فریمورک یافت می‌شوند؛ در standalone نیز bootstrap به‌طور خودکار
// آن‌ها را بارگذاری کرده است.
$hashing = new \Tavaan\Engines\Hashing\HashingEngine();

return new EncryptionEngine($hashing);
