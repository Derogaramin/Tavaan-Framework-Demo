<?php

declare(strict_types=1);

namespace Tavaan\Engines\ServerPort;

/**
 * نمایهٔ متادیتای موتور Server Port — تغییرناپذیر.
 */
final readonly class ServerPortProfile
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
        return new self('engine.server-port', '0.1.0', 'server', 2, 730);
    }
}
