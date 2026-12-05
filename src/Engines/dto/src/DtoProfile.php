<?php

declare(strict_types=1);

namespace Tavaan\Engines\Dto;

/**
 * نمایهٔ متادیتای موتور DTO — تغییرناپذیر.
 */
final readonly class DtoProfile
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
        return new self('engine.dto', '0.1.0', 'orm', 0, 370);
    }
}
