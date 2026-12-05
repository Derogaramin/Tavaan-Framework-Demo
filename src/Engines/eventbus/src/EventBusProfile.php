<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventBus;

/**
 * نمایهٔ متادیتای موتور Event Bus — تغییرناپذیر.
 */
final readonly class EventBusProfile
{
    public function __construct(
        public string $id,
        public string $version,
        public string $group,
        public int $layer,
        public int $phase,
    ) {
    }

    public static function fromManifest(): self
    {
        return new self('engine.event-bus', '0.1.0', 'event', 2, 700);
    }
}
