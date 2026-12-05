<?php

declare(strict_types=1);

/**
 * بارگذار خودکار بومی Tavaan — بدون Composer و بدون هیچ وابستگی خارجی.
 *
 * نگاشت فضای‌نام: Tavaan\ → src/
 * (موتور کامل Autoloader در گام ۲ — Kernel — موتور 002-autoloader پیاده می‌شود؛
 *  این حداقلِ لازم برای اجرای تست‌های گام ۱ است.)
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'Tavaan\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require $file;
    }
});
