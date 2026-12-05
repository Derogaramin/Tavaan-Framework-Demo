<?php

declare(strict_types=1);

namespace Tavaan\Engines\Process\Exceptions;

use Tavaan\Exception\TavaanException;

class ProcessEngineException extends TavaanException
{
    protected const CODE = 9419;
    public const MESSAGE_ID = 'ERR_Process';
    protected const DEFAULT_MESSAGE = 'خطای موتور فرایند';
}
