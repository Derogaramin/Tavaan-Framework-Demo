<?php

declare(strict_types=1);

// BC shim (مهاجرت به src/Core): Tavaan\Contracts\Kernel\ConfigContract → Tavaan\Core\Contracts\Kernel\ConfigContract
// ۱۵۲ فایل ارجاع‌دهنده بدون تغییر کار می‌کنند؛ این فایل فقط alias ثبت می‌کند.
// نکته: بررسی وجود با autoload=false تا بازفراخوانیِ بازگشتیِ autoloader برای همان نام رخ ندهد.
require_once __DIR__ . '/../../Core/Contracts/Kernel/ConfigContract.php';
if (!interface_exists('Tavaan\Contracts\Kernel\ConfigContract', false) && !class_exists('Tavaan\Contracts\Kernel\ConfigContract', false)) {
    class_alias('Tavaan\Core\Contracts\Kernel\ConfigContract', 'Tavaan\Contracts\Kernel\ConfigContract');
}
