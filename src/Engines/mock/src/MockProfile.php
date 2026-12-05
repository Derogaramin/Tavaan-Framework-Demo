<?php

declare(strict_types=1);

namespace Tavaan\Engines\Mock;

/**
 * نمایهٔ متادیتای موتور Mock — تغییرناپذیر.
 */
final readonly class MockProfile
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
        return new self('engine.mock', '0.1.0', 'testing', 1, 1020);
    }
}
