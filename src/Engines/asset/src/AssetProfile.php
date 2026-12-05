<?php

declare(strict_types=1);

namespace Tavaan\Engines\Asset;

/**
 * نمایهٔ متادیتای موتور Asset — تغییرناپذیر.
 */
final readonly class AssetProfile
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
        return new self('engine.asset', '0.1.0', 'presentation', 2, 560);
    }
}
