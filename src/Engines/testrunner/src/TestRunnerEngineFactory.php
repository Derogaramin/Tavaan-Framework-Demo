<?php

declare(strict_types=1);

namespace Tavaan\Engines\TestRunner;

use Tavaan\Engines\Assertion\AssertionEngine;
use Tavaan\Engines\Process\ProcessEngine;

final class TestRunnerEngineFactory
{
    public static function create(?ProcessEngine $process = null, ?AssertionEngine $assertion = null): TestRunnerEngine
    {
        return new TestRunnerEngine($process, $assertion);
    }
}
