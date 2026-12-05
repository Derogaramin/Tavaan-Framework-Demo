<?php

declare(strict_types=1);

namespace Tavaan\Engines\FlashMessages;

/**
 * نمایهٔ متادیتای موتور Flash Messages — تغییرناپذیر.
 */
final readonly class FlashMessagesProfile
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
        return new self('engine.flash-messages', '0.1.0', 'presentation', 2, 570);
    }
}
