<?php

declare(strict_types=1);

namespace Tavaan\Engines\CodeStyle;

/**
 * نمایهٔ متادیتای موتور Code Style — تغییرناپذیر.
 */
final readonly class CodeStyleProfile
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
        return new self('engine.code-style', '0.1.0', 'code-quality', 2, 1050);
    }
}
