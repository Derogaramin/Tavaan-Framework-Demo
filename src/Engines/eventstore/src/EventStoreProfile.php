<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventStore;

/**
 * نمایهٔ متادیتای موتور Event Store — تغییرناپذیر.
 */
final readonly class EventStoreProfile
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
        return new self('engine.event-store', '0.1.0', 'event', 2, 720);
    }
}
