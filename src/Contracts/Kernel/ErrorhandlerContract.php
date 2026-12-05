<?php

declare(strict_types=1);

// BC shim (مهاجرت به src/Core): Tavaan\Contracts\Kernel\ErrorhandlerContract → Tavaan\Core\Contracts\Kernel\ErrorhandlerContract
// ۱۵۲ فایل ارجاع‌دهنده بدون تغییر کار می‌کنند؛ این فایل فقط alias ثبت می‌کند.
// نکته: بررسی وجود با autoload=false تا بازفراخوانیِ بازگشتیِ autoloader برای همان نام رخ ندهد.
require_once __DIR__ . '/../../Core/Contracts/Kernel/ErrorhandlerContract.php';
if (!interface_exists('Tavaan\Contracts\Kernel\ErrorhandlerContract', false) && !class_exists('Tavaan\Contracts\Kernel\ErrorhandlerContract', false)) {
    class_alias('Tavaan\Core\Contracts\Kernel\ErrorhandlerContract', 'Tavaan\Contracts\Kernel\ErrorhandlerContract');
}
