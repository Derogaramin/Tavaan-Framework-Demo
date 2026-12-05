<?php

declare(strict_types=1);

namespace Tavaan\Engines\Fixture;

/**
 * نمایهٔ متادیتای موتور Fixture — تغییرناپذیر.
 */
final readonly class FixtureProfile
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
        return new self('engine.fixture', '0.1.0', 'testing', 1, 1030);
    }
}
