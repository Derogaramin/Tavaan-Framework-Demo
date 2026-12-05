<?php

declare(strict_types=1);

namespace Tavaan\Engines\Assertion;

/**
 * نمایهٔ متادیتای موتور Assertion — تغییرناپذیر.
 */
final readonly class AssertionProfile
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
        return new self('engine.assertion', '0.1.0', 'testing', 0, 1010);
    }
}
