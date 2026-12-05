<?php

declare(strict_types=1);

namespace Tavaan\Engines\Slug;

/**
 * نمایهٔ متادیتای موتور Slug — تغییرناپذیر.
 */
final readonly class SlugProfile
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
        return new self('engine.slug', '0.1.0', 'utility', 1, 195);
    }
}
