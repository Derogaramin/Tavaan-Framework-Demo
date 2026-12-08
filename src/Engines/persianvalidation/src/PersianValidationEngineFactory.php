<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianValidation;

use Tavaan\Engines\Str\StringEngine;

/**
 * کارخانهٔ موتور اعتبارسنجی فارسی — StringEngine تزریق می‌شود (di).
 */
final class PersianValidationEngineFactory
{
    public static function create(StringEngine $str): PersianValidationEngine
    {
        return new PersianValidationEngine($str);
    }
}
