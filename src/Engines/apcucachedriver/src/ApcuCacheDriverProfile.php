<?php

declare(strict_types=1);

namespace Tavaan\Engines\ApcuCacheDriver;

/**
 * نمایهٔ متادیتای موتور APCu Cache Driver — تغییرناپذیر.
 */
final readonly class ApcuCacheDriverProfile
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
        return new self('engine.cache.apcu', '0.1.0', 'cache', 1, 620);
    }
}
