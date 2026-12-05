<?php

declare(strict_types=1);

namespace Tavaan\Engines\OrmCore;

/**
 * نمایهٔ متادیتای موتور ORM Core — تغییرناپذیر.
 */
final readonly class OrmCoreProfile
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
        return new self('engine.orm-core', '0.1.0', 'orm', 2, 270);
    }
}
