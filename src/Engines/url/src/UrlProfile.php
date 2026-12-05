<?php

declare(strict_types=1);

namespace Tavaan\Engines\Url;

/**
 * نمایهٔ متادیتای موتور URL — تغییرناپذیر.
 */
final readonly class UrlProfile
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
        return new self('engine.url', '0.1.0', 'utility', 1, 198);
    }
}
