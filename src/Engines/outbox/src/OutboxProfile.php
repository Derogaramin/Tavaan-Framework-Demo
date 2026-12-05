<?php

declare(strict_types=1);

namespace Tavaan\Engines\Outbox;

/**
 * نمایهٔ متادیتای موتور Outbox — تغییرناپذیر.
 */
final readonly class OutboxProfile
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
        return new self('engine.outbox', '0.1.0', 'queue', 2, 680);
    }
}
