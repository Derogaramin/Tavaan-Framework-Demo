<?php

declare(strict_types=1);

namespace Tavaan\Engines\FileSessionDriver;

/**
 * نمایهٔ متادیتای موتور File Session Driver — تغییرناپذیر.
 */
final readonly class FileSessionDriverProfile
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
        return new self('engine.session.file-driver', '0.1.0', 'security', 2, 410);
    }
}
