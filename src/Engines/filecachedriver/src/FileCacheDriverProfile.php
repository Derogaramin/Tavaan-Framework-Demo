<?php

declare(strict_types=1);

namespace Tavaan\Engines\FileCacheDriver;

/**
 * نمایهٔ متادیتای موتور File Cache Driver — تغییرناپذیر.
 */
final readonly class FileCacheDriverProfile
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
        return new self('engine.cache.file', '0.1.0', 'cache', 1, 610);
    }
}
