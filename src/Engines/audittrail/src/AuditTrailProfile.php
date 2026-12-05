<?php

declare(strict_types=1);

namespace Tavaan\Engines\AuditTrail;

/**
 * نمایهٔ متادیتای موتور Audit Trail — تغییرناپذیر.
 */
final readonly class AuditTrailProfile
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
        return new self('engine.audit-trail', '0.1.0', 'observability', 2, 480);
    }
}
