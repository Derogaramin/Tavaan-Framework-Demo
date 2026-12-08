<?php

declare(strict_types=1);

namespace Tavaan\Engines\Deployment;

use Tavaan\Engines\Config;
use Tavaan\Engines\Process\ProcessEngine;
use Tavaan\Engines\Rbac\RbacEngine;
use Tavaan\Engines\Secret\SecretEngine;

/**
 * کارخانهٔ موتور استقرار (موتور ۱۲۴).
 *
 * Path B: ProcessEngine + SecretEngine + Config الزامی‌اند (استقرار واقعی).
 * RbacEngine اختیاری است (بدون آن، استقرار تنها در dev مجاز).
 */
final class DeploymentEngineFactory
{
    public static function create(
        ProcessEngine $process,
        SecretEngine $secret,
        Config $config,
        ?RbacEngine $rbac = null,
    ): DeploymentEngine {
        return new DeploymentEngine($process, $secret, $config, $rbac);
    }
}
