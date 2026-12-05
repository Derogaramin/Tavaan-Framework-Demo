<?php

declare(strict_types=1);

namespace Tavaan\Engines\CodeStyle;

final class CodeStyleEngineFactory
{
    public static function create(): CodeStyleEngine
    {
        return new CodeStyleEngine();
    }
}
