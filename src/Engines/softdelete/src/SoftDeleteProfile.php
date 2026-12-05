<?php

declare(strict_types=1);

namespace Tavaan\Engines\SoftDelete;

/**
 * نمایهٔ متادیتای موتور Soft Delete — تغییرناپذیر.
 */
final readonly class SoftDeleteProfile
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
        return new self('engine.soft-delete', '0.1.0', 'orm', 2, 330);
    }
}
