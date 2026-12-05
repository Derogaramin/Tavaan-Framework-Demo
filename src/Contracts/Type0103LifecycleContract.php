<?php

declare(strict_types=1);

// BC shim (مهاجرت به src/Core): Tavaan\Contracts\Type0103LifecycleContract → Tavaan\Core\Contracts\Type0103LifecycleContract
// ۱۵۲ فایل ارجاع‌دهنده بدون تغییر کار می‌کنند؛ این فایل فقط alias ثبت می‌کند.
// نکته: بررسی وجود با autoload=false تا بازفراخوانیِ بازگشتیِ autoloader برای همان نام رخ ندهد.
require_once __DIR__ . '/../Core/Contracts/Type0103LifecycleContract.php';
if (!interface_exists('Tavaan\Contracts\Type0103LifecycleContract', false) && !class_exists('Tavaan\Contracts\Type0103LifecycleContract', false)) {
    class_alias('Tavaan\Core\Contracts\Type0103LifecycleContract', 'Tavaan\Contracts\Type0103LifecycleContract');
}
