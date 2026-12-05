<?php

declare(strict_types=1);

namespace Tavaan\Engines\Password;

/**
 * نمایهٔ متادیتای موتور Password — تغییرناپذیر.
 */
final readonly class PasswordProfile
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
        return new self('engine.password', '0.1.0', 'security', 2, 320);
    }
}
