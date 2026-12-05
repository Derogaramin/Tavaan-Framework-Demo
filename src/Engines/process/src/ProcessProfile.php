<?php

declare(strict_types=1);

namespace Tavaan\Engines\Process;

/**
 * نمایهٔ متادیتای موتور Process — تغییرناپذیر.
 */
final readonly class ProcessProfile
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
        return new self('engine.process', '0.1.0', 'io', 2, 80);
    }
}
