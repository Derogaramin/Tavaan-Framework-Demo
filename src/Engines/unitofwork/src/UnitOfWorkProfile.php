<?php

declare(strict_types=1);

namespace Tavaan\Engines\UnitOfWork;

/**
 * نمایهٔ متادیتای موتور Unit of Work — تغییرناپذیر.
 */
final readonly class UnitOfWorkProfile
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
        return new self('engine.unit-of-work', '0.1.0', 'orm', 2, 300);
    }
}
