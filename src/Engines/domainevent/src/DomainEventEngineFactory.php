<?php

declare(strict_types=1);

namespace Tavaan\Engines\DomainEvent;

final class DomainEventEngineFactory
{
    public static function create(): DomainEventEngine
    {
        return new DomainEventEngine();
    }
}
