<?php

declare(strict_types=1);

namespace Tavaan\Engines\Deployment;

final class DeploymentEngineFactory
{
    public static function create(): DeploymentEngine
    {
        return new DeploymentEngine();
    }
}
