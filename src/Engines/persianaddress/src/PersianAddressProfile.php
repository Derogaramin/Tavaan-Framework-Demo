<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianAddress;

/**
 * نمایهٔ متادیتای موتور Persian Address — تغییرناپذیر.
 */
final readonly class PersianAddressProfile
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
        return new self('engine.persian-address', '0.1.0', 'persian-first', 1, 870);
    }
}
