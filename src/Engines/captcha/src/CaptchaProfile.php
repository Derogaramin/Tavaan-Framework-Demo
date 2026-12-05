<?php

declare(strict_types=1);

namespace Tavaan\Engines\Captcha;

/**
 * نمایهٔ متادیتای موتور Captcha — تغییرناپذیر.
 */
final readonly class CaptchaProfile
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
        return new self('engine.captcha', '0.1.0', 'security', 2, 370);
    }
}
