<?php

declare(strict_types=1);

namespace Tavaan\Engines\Cli;

final class CliEngineFactory
{
    public static function create(): CliEngine
    {
        return new CliEngine();
    }
}
