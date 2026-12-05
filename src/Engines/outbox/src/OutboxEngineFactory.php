<?php

declare(strict_types=1);

namespace Tavaan\Engines\Outbox;

final class OutboxEngineFactory
{
    public static function create(): OutboxEngine
    {
        return new OutboxEngine();
    }
}
