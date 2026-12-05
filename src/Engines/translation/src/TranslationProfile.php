<?php

declare(strict_types=1);

namespace Tavaan\Engines\Translation;

/**
 * نمایهٔ متادیتای موتور Translation — تغییرناپذیر.
 */
final readonly class TranslationProfile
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
        return new self('engine.translation', '0.1.0', 'localization', 1, 1110);
    }
}
