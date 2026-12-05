<?php

declare(strict_types=1);

// BC shim (مهاجرت به src/Core): Tavaan\Contracts\KitContract → Tavaan\Core\Contracts\KitContract
// ۱۵۲ فایل ارجاع‌دهنده بدون تغییر کار می‌کنند؛ این فایل فقط alias ثبت می‌کند.
// نکته: بررسی وجود با autoload=false تا بازفراخوانیِ بازگشتیِ autoloader برای همان نام رخ ندهد.
require_once __DIR__ . '/../Core/Contracts/KitContract.php';
if (!interface_exists('Tavaan\Contracts\KitContract', false) && !class_exists('Tavaan\Contracts\KitContract', false)) {
    class_alias('Tavaan\Core\Contracts\KitContract', 'Tavaan\Contracts\KitContract');
}
