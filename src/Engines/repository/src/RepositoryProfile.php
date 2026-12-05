<?php

declare(strict_types=1);

namespace Tavaan\Engines\Repository;

/**
 * نمایهٔ متادیتای موتور Repository — تغییرناپذیر.
 */
final readonly class RepositoryProfile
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
        return new self('engine.repository', '0.1.0', 'persistence', 2, 240);
    }
}
