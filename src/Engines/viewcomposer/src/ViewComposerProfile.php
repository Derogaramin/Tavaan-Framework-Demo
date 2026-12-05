<?php

declare(strict_types=1);

namespace Tavaan\Engines\ViewComposer;

/**
 * نمایهٔ متادیتای موتور View Composer — تغییرناپذیر.
 */
final readonly class ViewComposerProfile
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
        return new self('engine.view-composer', '0.1.0', 'presentation', 2, 545);
    }
}
