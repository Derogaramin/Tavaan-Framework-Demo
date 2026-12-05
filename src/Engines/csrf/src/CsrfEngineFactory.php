<?php

declare(strict_types=1);

namespace Tavaan\Engines\Csrf;

final class CsrfEngineFactory
{
    public static function create(): CsrfEngine
    {
        return new CsrfEngine();
    }
}
