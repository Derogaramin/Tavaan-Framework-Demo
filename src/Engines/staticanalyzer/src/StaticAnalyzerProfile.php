<?php

declare(strict_types=1);

namespace Tavaan\Engines\StaticAnalyzer;

/**
 * نمایهٔ متادیتای موتور Static Analyzer — تغییرناپذیر.
 */
final readonly class StaticAnalyzerProfile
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
        return new self('engine.static-analyzer', '0.1.0', 'code-quality', 2, 1040);
    }
}
