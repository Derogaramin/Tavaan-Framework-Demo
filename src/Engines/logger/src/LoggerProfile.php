<?php

declare(strict_types=1);

namespace Tavaan\Engines\Logger;

/**
 * نمایهٔ متادیتای موتور Logger — تغییرناپذیر.
 */
final readonly class LoggerProfile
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
        return new self('engine.logger', '0.1.0', 'observability', 1, 450);
    }
}
