<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianString;

final class PersianStringEngineFactory
{
    public static function create(): PersianStringEngine
    {
        return new PersianStringEngine();
    }
}
