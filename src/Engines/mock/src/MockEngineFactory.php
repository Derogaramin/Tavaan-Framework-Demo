<?php

declare(strict_types=1);

namespace Tavaan\Engines\Mock;

final class MockEngineFactory
{
    public static function create(): MockEngine
    {
        return new MockEngine();
    }
}
