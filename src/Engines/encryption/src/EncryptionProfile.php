<?php

declare(strict_types=1);

namespace Tavaan\Engines\Encryption;

/**
 * نمایهٔ متادیتای موتور Encryption — تغییرناپذیر.
 */
final readonly class EncryptionProfile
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
        return new self('engine.encryption', '0.1.0', 'security', 1, 300);
    }
}
