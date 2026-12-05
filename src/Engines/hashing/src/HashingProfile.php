<?php

declare(strict_types=1);

namespace Tavaan\Engines\Hashing;

/**
 * نمایهٔ متادیتای موتور Hashing — تغییرناپذیر.
 */
final readonly class HashingProfile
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
        return new self('engine.hashing', '0.1.0', 'security', 1, 310);
    }
}
