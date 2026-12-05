<?php

declare(strict_types=1);

namespace Tavaan\Engines\Metrics;

final class MetricsEngineFactory
{
    public static function create(): MetricsEngine
    {
        return new MetricsEngine();
    }
}
