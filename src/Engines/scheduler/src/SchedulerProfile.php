<?php

declare(strict_types=1);

namespace Tavaan\Engines\Scheduler;

/**
 * نمایهٔ متادیتای موتور Scheduler — تغییرناپذیر.
 */
final readonly class SchedulerProfile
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
        return new self('engine.scheduler', '0.1.0', 'queue', 2, 670);
    }
}
