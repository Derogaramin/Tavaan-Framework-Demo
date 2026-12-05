<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianNumber;

/**
 * نمایهٔ متادیتای موتور Persian Number — تغییرناپذیر.
 */
final readonly class PersianNumberProfile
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
        return new self('engine.persian-number', '0.1.0', 'persian-first', 0, 810);
    }
}
