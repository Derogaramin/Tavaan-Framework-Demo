<?php

declare(strict_types=1);

namespace Tavaan\Engines\Response;

/**
 * نمایهٔ متادیتای موتور Response — تغییرناپذیر.
 */
final readonly class ResponseProfile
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
        return new self('engine.response', '0.1.0', 'presentation', 2, 510);
    }
}
