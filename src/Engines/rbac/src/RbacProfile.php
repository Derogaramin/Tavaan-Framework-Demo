<?php

declare(strict_types=1);

namespace Tavaan\Engines\Rbac;

/**
 * نمایهٔ متادیتای موتور RBAC — تغییرناپذیر.
 */
final readonly class RbacProfile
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
        return new self('engine.rbac', '0.1.0', 'security', 2, 340);
    }
}
