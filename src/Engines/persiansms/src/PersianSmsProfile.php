<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms;

/**
 * نمایهٔ متادیتای موتور Persian SMS — تغییرناپذیر.
 */
final readonly class PersianSmsProfile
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
        return new self('engine.persian-sms', '0.1.0', 'persian-first', 2, 850);
    }
}
