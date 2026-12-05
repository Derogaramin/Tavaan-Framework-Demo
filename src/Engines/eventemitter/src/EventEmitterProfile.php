<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventEmitter;

/**
 * نمایهٔ متادیتای موتور Event Emitter — تغییرناپذیر.
 */
final readonly class EventEmitterProfile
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
        return new self('engine.event-emitter', '0.1.0', 'debug', 2, 1090);
    }
}
