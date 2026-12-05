<?php

declare(strict_types=1);

namespace Tavaan\Engines\SchemaBuilder;

/**
 * نمایهٔ متادیتای موتور Schema Builder — تغییرناپذیر.
 */
final readonly class SchemaBuilderProfile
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
        return new self('engine.schema-builder', '0.1.0', 'persistence', 2, 205);
    }
}
