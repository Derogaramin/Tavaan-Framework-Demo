<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianDate;

/**
 * نمایهٔ متادیتای موتور Persian Date — تغییرناپذیر.
 */
final readonly class PersianDateProfile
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
        return new self('engine.persian-date', '0.1.0', 'persian-first', 1, 800);
    }
}
