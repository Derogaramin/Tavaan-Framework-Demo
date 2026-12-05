<?php

declare(strict_types=1);

namespace Tavaan\Engines\View;

/**
 * نمایهٔ متادیتای موتور View — تغییرناپذیر.
 */
final readonly class ViewProfile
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
        return new self('engine.view', '0.1.0', 'presentation', 2, 540);
    }
}
