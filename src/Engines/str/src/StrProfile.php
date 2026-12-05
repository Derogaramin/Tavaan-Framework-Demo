<?php

declare(strict_types=1);

namespace Tavaan\Engines\Str;

/**
 * نمایهٔ متادیتای موتور String — تغییرناپذیر.
 */
final readonly class StrProfile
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
        return new self('engine.string', '0.1.0', 'utility', 0, 150);
    }
}
