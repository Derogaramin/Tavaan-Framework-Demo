<?php

declare(strict_types=1);

namespace Tavaan\Engines\Upload;

/**
 * نمایهٔ متادیتای موتور Upload — تغییرناپذیر.
 */
final readonly class UploadProfile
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
        return new self('engine.upload', '0.1.0', 'io', 2, 110);
    }
}
