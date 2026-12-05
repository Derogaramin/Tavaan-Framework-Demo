<?php

declare(strict_types=1);

namespace Tavaan\Engines\Csrf;

/**
 * نمایهٔ متادیتای موتور CSRF — تغییرناپذیر.
 */
final readonly class CsrfProfile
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
        return new self('engine.csrf', '0.1.0', 'security', 2, 350);
    }
}
