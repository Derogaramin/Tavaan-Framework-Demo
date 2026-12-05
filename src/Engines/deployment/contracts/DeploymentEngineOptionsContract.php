<?php

declare(strict_types=1);

namespace Tavaan\Engines\Deployment;

/**
 * قرارداد گزینه‌های موتور Deployment & CI/CD (scaffolding فاز مهاجرت).
 */
interface DeploymentEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
