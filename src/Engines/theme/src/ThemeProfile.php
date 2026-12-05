<?php

declare(strict_types=1);

namespace Tavaan\Engines\Theme;

/**
 * نمایهٔ متادیتای موتور Theme — تغییرناپذیر.
 */
final readonly class ThemeProfile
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
        return new self('engine.theme', '0.1.0', 'presentation', 2, 550);
    }
}
