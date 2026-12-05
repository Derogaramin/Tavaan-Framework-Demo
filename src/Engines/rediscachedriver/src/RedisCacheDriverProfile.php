<?php

declare(strict_types=1);

namespace Tavaan\Engines\RedisCacheDriver;

/**
 * نمایهٔ متادیتای موتور Redis Cache Driver — تغییرناپذیر.
 */
final readonly class RedisCacheDriverProfile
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
        return new self('engine.cache.redis', '0.1.0', 'cache', 2, 630);
    }
}
