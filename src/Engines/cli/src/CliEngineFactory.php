<?php

declare(strict_types=1);

namespace Tavaan\Engines\Cli;

use Tavaan\Engines\Process\ProcessEngine;

final class CliEngineFactory
{
    public static function create(?ProcessEngine $process = null): CliEngine
    {
        return new CliEngine($process);
    }
}
