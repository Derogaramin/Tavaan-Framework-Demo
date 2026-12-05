<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

/**
 * نمایهٔ متادیتای موتور Persian Payment — تغییرناپذیر.
 */
final readonly class PersianPaymentProfile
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
        return new self('engine.persian-payment', '0.1.0', 'persian-first', 2, 840);
    }
}
