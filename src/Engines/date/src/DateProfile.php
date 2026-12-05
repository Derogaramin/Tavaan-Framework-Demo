<?php

declare(strict_types=1);

namespace Tavaan\Engines\Date;

/**
 * نمایهٔ متادیتای موتور Date — تغییرناپذیر.
 */
final readonly class DateProfile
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
        return new self('engine.date', '0.1.0', 'utility', (int) 0, (int) 180);
    }
}
