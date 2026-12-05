<?php

declare(strict_types=1);

namespace Tavaan\Engines\TemplateHelper;

/**
 * نمایهٔ متادیتای موتور Template Helper — تغییرناپذیر.
 */
final readonly class TemplateHelperProfile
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
        return new self('engine.template-helper', '0.1.0', 'template', 2, 1150);
    }
}
