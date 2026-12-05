<?php

declare(strict_types=1);

namespace Tavaan\Engines\SecurityMonitor;

/**
 * نمایهٔ متادیتای موتور Security Monitor — تغییرناپذیر.
 */
final readonly class SecurityMonitorProfile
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
        return new self('engine.security-monitor', '0.1.0', 'observability', 2, 490);
    }
}
