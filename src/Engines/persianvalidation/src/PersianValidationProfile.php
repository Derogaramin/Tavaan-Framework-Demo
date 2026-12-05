<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianValidation;

/**
 * نمایهٔ متادیتای موتور Persian Validation — تغییرناپذیر.
 */
final readonly class PersianValidationProfile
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
        return new self('engine.persian-validation', '0.1.0', 'persian-first', 1, 830);
    }
}
