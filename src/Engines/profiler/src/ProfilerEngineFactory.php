<?php

declare(strict_types=1);

namespace Tavaan\Engines\Profiler;

final class ProfilerEngineFactory
{
    public static function create(): ProfilerEngine
    {
        return new ProfilerEngine();
    }
}
