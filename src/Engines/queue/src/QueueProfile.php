<?php

declare(strict_types=1);

namespace Tavaan\Engines\Queue;

/**
 * نمایهٔ متادیتای موتور Queue — تغییرناپذیر.
 */
final readonly class QueueProfile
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
        return new self('engine.queue', '0.1.0', 'queue', 2, 650);
    }
}
