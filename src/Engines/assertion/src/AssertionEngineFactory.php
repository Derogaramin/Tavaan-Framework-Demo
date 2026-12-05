<?php

declare(strict_types=1);

namespace Tavaan\Engines\Assertion;

final class AssertionEngineFactory
{
    public static function create(): AssertionEngine
    {
        return new AssertionEngine();
    }
}
