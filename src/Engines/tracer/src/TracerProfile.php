<?php

declare(strict_types=1);

namespace Tavaan\Engines\Tracer;

/**
 * نمایهٔ متادیتای موتور Tracer — تغییرناپذیر.
 */
final readonly class TracerProfile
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
        return new self('engine.tracer', '0.1.0', 'observability', 2, 470);
    }
}
