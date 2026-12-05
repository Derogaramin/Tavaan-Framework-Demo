<?php

declare(strict_types=1);

namespace Tavaan\Engines\Deployment\Exceptions;

use Tavaan\Exception\TavaanException;

class DeploymentEngineException extends TavaanException
{
    protected const CODE = 9407;
    public const MESSAGE_ID = 'ERR_Deployment';
    protected const DEFAULT_MESSAGE = 'خطای موتور استقرار و CI/CD';
}
