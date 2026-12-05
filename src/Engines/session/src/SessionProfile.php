<?php

declare(strict_types=1);

namespace Tavaan\Engines\Session;

/**
 * نمایهٔ متادیتای موتور Session — تغییرناپذیر.
 */
final readonly class SessionProfile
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
        return new self('engine.session', '0.1.0', 'security', 2, 400);
    }
}
