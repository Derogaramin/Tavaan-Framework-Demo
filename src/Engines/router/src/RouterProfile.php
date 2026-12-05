<?php

declare(strict_types=1);

namespace Tavaan\Engines\Router;

/**
 * نمایهٔ متادیتای موتور Router — تغییرناپذیر.
 */
final readonly class RouterProfile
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
        return new self('engine.router', '0.1.0', 'presentation', 2, 530);
    }
}
