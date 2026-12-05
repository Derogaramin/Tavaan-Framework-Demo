<?php

declare(strict_types=1);

namespace Tavaan\Engines\Worker\Exceptions;

use Tavaan\Exception\TavaanException;

class WorkerEngineException extends TavaanException
{
    protected const CODE = 9480;
    public const MESSAGE_ID = 'ERR_Worker';
    protected const DEFAULT_MESSAGE = 'خطای موتور کارگر';
}
