<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianNumber;

use Tavaan\Engines\Str\StringEngine;

/**
 * کارخانهٔ موتور اعداد فارسی — StringEngine تزریق می‌شود (di).
 */
final class PersianNumberEngineFactory
{
    public static function create(StringEngine $str): PersianNumberEngine
    {
        return new PersianNumberEngine($str);
    }
}
