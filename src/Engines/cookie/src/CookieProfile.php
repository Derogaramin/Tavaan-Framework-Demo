<?php

declare(strict_types=1);

namespace Tavaan\Engines\Cookie;

/**
 * نمایهٔ متادیتای موتور Cookie — تغییرناپذیر.
 */
final readonly class CookieProfile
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
        return new self('engine.cookie', '0.1.0', 'io', 2, 120);
    }
}
