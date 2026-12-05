<?php

declare(strict_types=1);

namespace Tavaan\Engines\Scheduler;

final class SchedulerEngineFactory
{
    public static function create(): SchedulerEngine
    {
        return new SchedulerEngine();
    }
}
