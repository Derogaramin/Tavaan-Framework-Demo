<?php

declare(strict_types=1);

namespace Tavaan\Engines\Queue;

final class QueueEngineFactory
{
    public static function create(): QueueEngine
    {
        return new QueueEngine();
    }
}
