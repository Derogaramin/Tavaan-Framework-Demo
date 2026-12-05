<?php

declare(strict_types=1);

namespace Tavaan\Engines\Stream;

/**
 * نمایهٔ متادیتای موتور Stream — تغییرناپذیر.
 */
final readonly class StreamProfile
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
        return new self('engine.stream', '0.1.0', 'io', 1, 60);
    }
}
