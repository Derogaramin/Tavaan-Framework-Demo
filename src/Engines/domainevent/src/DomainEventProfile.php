<?php

declare(strict_types=1);

namespace Tavaan\Engines\DomainEvent;

/**
 * نمایهٔ متادیتای موتور Domain Event — تغییرناپذیر.
 */
final readonly class DomainEventProfile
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
        return new self('engine.domain-event', '0.1.0', 'domain', 2, 1120);
    }
}
