<?php

declare(strict_types=1);

// BC shim (مهاجرت به src/Core): Tavaan\Contracts\EngineContract → Tavaan\Core\Contracts\EngineContract
// ۱۵۲ فایل ارجاع‌دهنده بدون تغییر کار می‌کنند؛ این فایل فقط alias ثبت می‌کند.
// نکته: بررسی وجود با autoload=false تا بازفراخوانیِ بازگشتیِ autoloader برای همان نام رخ ندهد.
require_once __DIR__ . '/../Core/Contracts/EngineContract.php';
if (!interface_exists('Tavaan\Contracts\EngineContract', false) && !class_exists('Tavaan\Contracts\EngineContract', false)) {
    class_alias('Tavaan\Core\Contracts\EngineContract', 'Tavaan\Contracts\EngineContract');
}
