<?php

declare(strict_types=1);

namespace Tavaan\Engines\File;

/**
 * نمایهٔ متادیتای موتور File — تغییرناپذیر.
 */
final readonly class FileProfile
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
        return new self('engine.file', '0.1.0', 'io', 1, 50);
    }
}
