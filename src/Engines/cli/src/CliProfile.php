<?php

declare(strict_types=1);

namespace Tavaan\Engines\Cli;

/**
 * نمایهٔ متادیتای موتور CLI — تغییرناپذیر.
 */
final readonly class CliProfile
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
        return new self('engine.cli', '0.1.0', 'server', 2, 750);
    }
}
