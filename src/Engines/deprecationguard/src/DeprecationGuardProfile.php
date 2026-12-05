<?php

declare(strict_types=1);

namespace Tavaan\Engines\DeprecationGuard;

/**
 * نمایهٔ متادیتای موتور Deprecation Guard — تغییرناپذیر.
 */
final readonly class DeprecationGuardProfile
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
        return new self('engine.deprecation-guard', '0.1.0', 'code-quality', 2, 1060);
    }
}
