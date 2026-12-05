<?php

declare(strict_types=1);

namespace Tavaan\Engines\Audit;

/**
 * نمایهٔ متادیتای موتور Audit — تغییرناپذیر.
 */
final readonly class AuditProfile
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
        return new self('engine.audit', '0.1.0', 'security', 2, 390);
    }
}
