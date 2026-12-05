<?php

declare(strict_types=1);

namespace Tavaan\Engines\MemoryCacheDriver;

/**
 * نمایهٔ متادیتای موتور Memory Cache Driver — تغییرناپذیر.
 */
final readonly class MemoryCacheDriverProfile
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
        return new self('engine.cache.memory', '0.1.0', 'cache', 1, 640);
    }
}
