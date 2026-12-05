<?php

declare(strict_types=1);

// BC shim (مهاجرت به src/Core): Tavaan\Contracts\Kernel\AutoloaderContract → Tavaan\Core\Contracts\Kernel\AutoloaderContract
// ۱۵۲ فایل ارجاع‌دهنده بدون تغییر کار می‌کنند؛ این فایل فقط alias ثبت می‌کند.
// نکته: بررسی وجود با autoload=false تا بازفراخوانیِ بازگشتیِ autoloader برای همان نام رخ ندهد.
require_once __DIR__ . '/../../Core/Contracts/Kernel/AutoloaderContract.php';
if (!interface_exists('Tavaan\Contracts\Kernel\AutoloaderContract', false) && !class_exists('Tavaan\Contracts\Kernel\AutoloaderContract', false)) {
    class_alias('Tavaan\Core\Contracts\Kernel\AutoloaderContract', 'Tavaan\Contracts\Kernel\AutoloaderContract');
}
