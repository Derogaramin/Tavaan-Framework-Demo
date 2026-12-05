<?php

declare(strict_types=1);

namespace Tavaan\Engines\Secret;

/**
 * نمایهٔ متادیتای موتور Secret — تغییرناپذیر.
 */
final readonly class SecretProfile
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
        return new self('engine.secret', '0.1.0', 'security', 1, 380);
    }
}
