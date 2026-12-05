<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianString;

/**
 * نمایهٔ متادیتای موتور Persian String — تغییرناپذیر.
 */
final readonly class PersianStringProfile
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
        return new self('engine.persian-string', '0.1.0', 'persian-first', 0, 820);
    }
}
