<?php

declare(strict_types=1);

namespace Tavaan\Engines\LazyProxy;

/**
 * نمایهٔ متادیتای موتور Lazy Proxy — تغییرناپذیر.
 */
final readonly class LazyProxyProfile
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
        return new self('engine.lazy-proxy', '0.1.0', 'orm', 2, 320);
    }
}
