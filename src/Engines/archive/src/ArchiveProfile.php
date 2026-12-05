<?php

declare(strict_types=1);

namespace Tavaan\Engines\Archive;

/**
 * نمایهٔ متادیتای موتور Archive — تغییرناپذیر.
 */
final readonly class ArchiveProfile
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
        return new self('engine.archive', '0.1.0', 'io', 2, 90);
    }
}
