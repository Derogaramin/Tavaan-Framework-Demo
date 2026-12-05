<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianValidation;

final class PersianValidationEngineFactory
{
    public static function create(): PersianValidationEngine
    {
        return new PersianValidationEngine();
    }
}
