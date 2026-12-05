<?php

declare(strict_types=1);

namespace Tavaan\Engines\Json;

/**
 * نمایهٔ متادیتای موتور Array — تغییرناپذیر.
 */
final readonly class JsonProfile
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
        return new self('engine.array', '0.1.0', 'utility', (int) 0, (int) 160);
    }
}
