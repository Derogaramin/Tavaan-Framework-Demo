<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPost;

/**
 * نمایهٔ متادیتای موتور Persian Post — تغییرناپذیر.
 */
final readonly class PersianPostProfile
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
        return new self('engine.persian-post', '0.1.0', 'persian-first', 2, 860);
    }
}
