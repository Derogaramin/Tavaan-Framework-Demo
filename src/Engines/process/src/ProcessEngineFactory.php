<?php

declare(strict_types=1);

namespace Tavaan\Engines\Process;

final class ProcessEngineFactory
{
    public static function create(): ProcessEngine
    {
        return new ProcessEngine();
    }
}
