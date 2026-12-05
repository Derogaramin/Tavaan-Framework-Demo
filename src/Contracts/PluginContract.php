<?php

declare(strict_types=1);

// BC shim (مهاجرت به src/Core): Tavaan\Contracts\PluginContract → Tavaan\Core\Contracts\PluginContract
// ۱۵۲ فایل ارجاع‌دهنده بدون تغییر کار می‌کنند؛ این فایل فقط alias ثبت می‌کند.
// نکته: بررسی وجود با autoload=false تا بازفراخوانیِ بازگشتیِ autoloader برای همان نام رخ ندهد.
require_once __DIR__ . '/../Core/Contracts/PluginContract.php';
if (!interface_exists('Tavaan\Contracts\PluginContract', false) && !class_exists('Tavaan\Contracts\PluginContract', false)) {
    class_alias('Tavaan\Core\Contracts\PluginContract', 'Tavaan\Contracts\PluginContract');
}
