<?php

declare(strict_types=1);

namespace Tavaan\Engines\SecurityMonitor;

final class SecurityMonitorEngineFactory
{
    public static function create(): SecurityMonitorEngine
    {
        return new SecurityMonitorEngine();
    }
}
