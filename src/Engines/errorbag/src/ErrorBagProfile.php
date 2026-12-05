<?php

declare(strict_types=1);

namespace Tavaan\Engines\ErrorBag;

/**
 * نمایهٔ متادیتای موتور Error Bag — تغییرناپذیر.
 */
final readonly class ErrorBagProfile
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
        return new self('engine.error-bag', '0.1.0', 'validation', 1, 400);
    }
}
