<?php

declare(strict_types=1);

namespace Tavaan\Engines\Auth;

/**
 * نمایهٔ متادیتای موتور Auth — تغییرناپذیر.
 */
final readonly class AuthProfile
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
        return new self('engine.auth', '0.1.0', 'security', 2, 330);
    }
}
