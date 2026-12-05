<?php

declare(strict_types=1);

namespace Tavaan\Engines\Localization;

final class LocalizationEngineFactory
{
    public static function create(): LocalizationEngine
    {
        return new LocalizationEngine();
    }
}
