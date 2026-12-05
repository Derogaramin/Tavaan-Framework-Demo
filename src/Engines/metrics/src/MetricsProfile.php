<?php

declare(strict_types=1);

namespace Tavaan\Engines\Metrics;

/**
 * نمایهٔ متادیتای موتور Metrics — تغییرناپذیر.
 */
final readonly class MetricsProfile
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
        return new self('engine.metrics', '0.1.0', 'observability', 2, 460);
    }
}
