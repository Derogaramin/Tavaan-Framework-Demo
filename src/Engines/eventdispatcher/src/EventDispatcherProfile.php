<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventDispatcher;

/**
 * نمایهٔ متادیتای موتور Event Dispatcher — تغییرناپذیر.
 */
final readonly class EventDispatcherProfile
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
        return new self('engine.event-dispatcher', '0.1.0', 'event', 2, 710);
    }
}
