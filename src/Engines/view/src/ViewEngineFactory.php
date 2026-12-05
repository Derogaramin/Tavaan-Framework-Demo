<?php

declare(strict_types=1);

namespace Tavaan\Engines\View;

final class ViewEngineFactory
{
    public static function create(): ViewEngine
    {
        return new ViewEngine();
    }
}
