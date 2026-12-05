<?php

declare(strict_types=1);

namespace Tavaan\Engines\Fixture;

final class FixtureEngineFactory
{
    public static function create(): FixtureEngine
    {
        return new FixtureEngine();
    }
}
