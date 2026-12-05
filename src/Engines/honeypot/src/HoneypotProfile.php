<?php

declare(strict_types=1);

namespace Tavaan\Engines\Honeypot;

/**
 * نمایهٔ متادیتای موتور Honeypot — تغییرناپذیر.
 */
final readonly class HoneypotProfile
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
        return new self('engine.honeypot', '0.1.0', 'security', 2, 375);
    }
}
