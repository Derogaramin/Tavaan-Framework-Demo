<?php

declare(strict_types=1);

namespace Tavaan\Engines\Deployment;

/**
 * نمایهٔ متادیتای موتور Deployment & CI/CD — تغییرناپذیر.
 */
final readonly class DeploymentProfile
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
        return new self('engine.deployment', '0.1.0', 'devops', 2, 1160);
    }
}
