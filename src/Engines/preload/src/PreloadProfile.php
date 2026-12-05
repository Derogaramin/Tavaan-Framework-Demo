<?php

declare(strict_types=1);

namespace Tavaan\Engines\Preload;

/**
 * نمایهٔ متادیتای موتور Preload — تغییرناپذیر.
 */
final readonly class PreloadProfile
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
        return new self('engine.preload', '0.1.0', 'server', 2, 740);
    }
}
