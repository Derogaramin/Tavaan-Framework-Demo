<?php

declare(strict_types=1);

namespace Tavaan\Engines\ValueObject;

/**
 * نمایهٔ متادیتای موتور Value Object — تغییرناپذیر.
 */
final readonly class ValueObjectProfile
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
        return new self('engine.value-object', '0.1.0', 'domain', 1, 1130);
    }
}
