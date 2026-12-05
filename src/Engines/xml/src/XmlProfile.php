<?php

declare(strict_types=1);

namespace Tavaan\Engines\Xml;

/**
 * نمایهٔ متادیتای موتور XML — تغییرناپذیر.
 */
final readonly class XmlProfile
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
        return new self('engine.xml', '0.1.0', 'utility', (int) 0, (int) 202);
    }
}
