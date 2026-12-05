<?php

declare(strict_types=1);

namespace Tavaan\Engines\Worker;

/**
 * نمایهٔ متادیتای موتور Worker — تغییرناپذیر.
 */
final readonly class WorkerProfile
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
        return new self('engine.worker', '0.1.0', 'queue', 3, 660);
    }
}
