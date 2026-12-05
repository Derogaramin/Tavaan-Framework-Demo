<?php

declare(strict_types=1);

namespace Tavaan\Engines\Validator;

/**
 * نمایهٔ متادیتای موتور Validator — تغییرناپذیر.
 */
final readonly class ValidatorProfile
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
        return new self('engine.validator', '0.1.0', 'validation', 2, 390);
    }
}
