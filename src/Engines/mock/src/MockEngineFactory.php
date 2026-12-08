<?php

declare(strict_types=1);

namespace Tavaan\Engines\Mock;

use Tavaan\Engines\Config;

final class MockEngineFactory
{
    public static function create(?Config $config = null): MockEngine
    {
        return new MockEngine($config);
    }
}
