<?php

declare(strict_types=1);

namespace Tavaan\Engines\Number;

/**
 * نمایهٔ متادیتای موتور Number — تغییرناپذیر.
 */
final readonly class NumberProfile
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
        return new self('engine.number', '0.1.0', 'utility', (int) 0, (int) 170);
    }
}
