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

// مهاجرت چندفایلی (ساختار جدید.md، بخش ۱۰.۲/۱۰.۳-۱۰.۷): بارگذاری واحدهای مستقل در
// src/Engines/<name>/ و app/<Kind>s/<name>/ با زیرپوشه‌های {src,contracts,exceptions}.
// قاعده: Tavaan\<Prefix>\<Unit>\<rest> → <baseDir>/<strtolower(Unit)>/{src|contracts|exceptions}/<rest>.php
// واحدهای تک‌فایلی قدیمی (بدون زیربخش) همچنان توسط PSR-4 بالا حل می‌شوند.
spl_autoload_register(static function (string $class): void {
    $prefixMap = [
        'Tavaan\\Engines\\'  => __DIR__ . '/src/Engines/',
        'Tavaan\\Plugins\\'  => __DIR__ . '/app/Plugins/',
        'Tavaan\\Modules\\'  => __DIR__ . '/app/Modules/',
        'Tavaan\\Services\\' => __DIR__ . '/app/Services/',
        'Tavaan\\Themes\\'   => __DIR__ . '/app/Themes/',
        'Tavaan\\Kits\\'     => __DIR__ . '/app/Kits/',
    ];
    foreach ($prefixMap as $prefix => $baseDir) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }
        $relative = substr($class, strlen($prefix));
        $pos = strpos($relative, '\\');
        if ($pos === false) {
            return; // تک‌فایلی قدیمی → PSR-4
        }
        $unit = substr($relative, 0, $pos);
        $rest = substr($relative, $pos + 1);
        $restPath = str_replace('\\', '/', $rest);
        // نام دایرکتوری ممکن است lowercase ساده (errorhandler) یا خط‌تیره‌دار (sample-demo) باشد.
        $dirCandidates = [
            strtolower($unit),
            strtolower(preg_replace('/([a-z0-9])([A-Z])/', '$1-$2', $unit)),
        ];
        foreach ($dirCandidates as $dirName) {
            $base = $baseDir . $dirName;
            // فایل‌های exceptions در فضانام <Unit>\Exceptions و contracts در فضانام
            // <Unit> قرار دارند (ساختار جدید.md ۱۰.۷). وقتی rest با پیشوند فضانام
            // متناظر آغاز شود، نسخهٔ بدون پیشوند نیز امتحان می‌شود تا
            // Tavaan\..\Unit\Exceptions\X → exceptions/X.php حل شود.
            $subPrefixes = ['src' => null, 'contracts' => 'Contracts', 'exceptions' => 'Exceptions'];
            foreach ($subPrefixes as $sub => $prefix) {
                $candidates = [$restPath];
                if ($prefix !== null && str_starts_with($restPath, $prefix . '/')) {
                    $candidates[] = substr($restPath, strlen($prefix) + 1);
                }
                foreach ($candidates as $rp) {
                    $file = $base . '/' . $sub . '/' . $rp . '.php';
                    if (is_file($file)) {
                        require $file;
                        return;
                    }
                }
            }
        }

        return;
    }
});
