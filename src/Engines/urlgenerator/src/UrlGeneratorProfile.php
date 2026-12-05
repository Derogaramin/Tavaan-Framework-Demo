<?php

declare(strict_types=1);

namespace Tavaan\Engines\UrlGenerator;

/**
 * نمایهٔ متادیتای موتور URL Generator — تغییرناپذیر.
 */
final readonly class UrlGeneratorProfile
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
        return new self('engine.url-generator', '0.1.0', 'presentation', 2, 535);
    }
}
