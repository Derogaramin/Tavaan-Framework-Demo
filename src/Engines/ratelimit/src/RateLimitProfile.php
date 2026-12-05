<?php

declare(strict_types=1);

namespace Tavaan\Engines\RateLimit;

/**
 * نمایهٔ متادیتای موتور Rate Limit — تغییرناپذیر.
 */
final readonly class RateLimitProfile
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
        return new self('engine.rate-limit', '0.1.0', 'security', 2, 360);
    }
}
