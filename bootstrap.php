<?php

declare(strict_types=1);

/**
 * بارگذار خودکار بومی Tavaan — بدون Composer و بدون هیچ وابستگی خارجی.
 *
 * نگاشت فضای‌نام: Tavaan\ → src/
 * (موتور کامل Autoloader در گام ۲ — Kernel — موتور 002-autoloader پیاده می‌شود؛
 *  این حداقلِ لازم برای اجرای تست‌های گام ۱ است.)
 */

// تضمین دفاعی بی‌اثری init.php درون فریمورک (ساختار جدید.md، بخش ۱۰.۱۰.۱).
// هر init.php در مرحلهٔ ۱ این ثابت را بررسی و return null می‌کند.
if (!\defined('TAVAAN_KERNEL_ACTIVE')) {
    \define('TAVAAN_KERNEL_ACTIVE', true);
}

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

// مهاجرت چندفایلی (ساختار جدید.md، بخش ۱۰.۲): بارگذاری موتورهای مستقل در
// src/Engines/<name>/{src,contracts,exceptions}/. قاعده:
//   Tavaan\Engines\<Unit>\<rest>  →  src/Engines/<strtolower(Unit)>/{src|contracts|exceptions}/<rest>.php
// موتورهای تک‌فایلی قدیمی (بدون زیربخش) همچنان توسط PSR-4 بالا حل می‌شوند.
spl_autoload_register(static function (string $class): void {
    $prefix = 'Tavaan\\Engines\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $pos = strpos($relative, '\\');
    if ($pos === false) {
        return; // تک‌فایلی قدیمی (مثل Tavaan\Engines\Cache) → PSR-4
    }
    $unit = substr($relative, 0, $pos);
    $rest = substr($relative, $pos + 1);
    $restPath = str_replace('\\', '/', $rest);
    $base = __DIR__ . '/src/Engines/' . strtolower($unit);
    foreach (['src', 'contracts', 'exceptions'] as $sub) {
        $file = $base . '/' . $sub . '/' . $restPath . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});
