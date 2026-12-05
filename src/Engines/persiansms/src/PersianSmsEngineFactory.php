<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms;

final class PersianSmsEngineFactory
{
    public static function create(): PersianSmsEngine
    {
        return new PersianSmsEngine();
    }
}
