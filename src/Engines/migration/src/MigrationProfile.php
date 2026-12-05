<?php

declare(strict_types=1);

namespace Tavaan\Engines\Migration;

/**
 * نمایهٔ متادیتای موتور Migration — تغییرناپذیر.
 */
final readonly class MigrationProfile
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
        return new self('engine.migration', '0.1.0', 'persistence', 2, 220);
    }
}
