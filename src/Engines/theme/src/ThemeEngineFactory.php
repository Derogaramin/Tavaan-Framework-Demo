<?php

declare(strict_types=1);

namespace Tavaan\Engines\Theme;

final class ThemeEngineFactory
{
    public static function create(): ThemeEngine
    {
        return new ThemeEngine();
    }
}
