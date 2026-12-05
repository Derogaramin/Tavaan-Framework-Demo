<?php

declare(strict_types=1);

namespace Tavaan\Engines\TestRunner;

/**
 * نمایهٔ متادیتای موتور Test Runner — تغییرناپذیر.
 */
final readonly class TestRunnerProfile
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
        return new self('engine.test-runner', '0.1.0', 'testing', 1, 1000);
    }
}
