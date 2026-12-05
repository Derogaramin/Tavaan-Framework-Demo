<?php

declare(strict_types=1);

namespace Tavaan\Engines\Worker;

final class WorkerEngineFactory
{
    public static function create(): WorkerEngine
    {
        return new WorkerEngine();
    }
}
