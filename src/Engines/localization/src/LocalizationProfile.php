<?php

declare(strict_types=1);

namespace Tavaan\Engines\Localization;

/**
 * نمایهٔ متادیتای موتور Localization — تغییرناپذیر.
 */
final readonly class LocalizationProfile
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
        return new self('engine.localization', '0.1.0', 'localization', 1, 1100);
    }
}
