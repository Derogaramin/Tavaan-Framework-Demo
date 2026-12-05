<?php

declare(strict_types=1);

namespace Tavaan\Engines\Metrics\Exceptions;

use Tavaan\Exception\TavaanException;

class MetricsEngineException extends TavaanException
{
    protected const CODE = 9427;
    public const MESSAGE_ID = 'ERR_Metrics';
    protected const DEFAULT_MESSAGE = 'خطای موتور معیارها';
}
