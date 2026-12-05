<?php

declare(strict_types=1);

namespace Tavaan\Engines\TestRunner;

final class TestRunnerEngineFactory
{
    public static function create(): TestRunnerEngine
    {
        return new TestRunnerEngine();
    }
}
