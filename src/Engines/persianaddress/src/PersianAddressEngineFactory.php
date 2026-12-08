<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianAddress;

use Tavaan\Engines\PersianValidation\PersianValidationEngine;

/**
 * کارخانهٔ موتور آدرس فارسی — PersianValidationEngine الزامی تزریق می‌شود (di).
 */
final class PersianAddressEngineFactory
{
    public static function create(PersianValidationEngine $validation): PersianAddressEngine
    {
        return new PersianAddressEngine($validation);
    }
}
