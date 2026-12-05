<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianDate;

final class PersianDateEngineFactory
{
    public static function create(): PersianDateEngine
    {
        return new PersianDateEngine();
    }
}
