<?php

declare(strict_types=1);

namespace Tavaan\Engines\Ulid;

/**
 * نمایهٔ متادیتای موتور ULID — تغییرناپذیر.
 */
final readonly class UlidProfile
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
        return new self('engine.ulid', '0.1.0', 'utility', 0, 192);
    }
}
