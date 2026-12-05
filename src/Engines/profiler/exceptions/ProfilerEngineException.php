<?php

declare(strict_types=1);

namespace Tavaan\Engines\Profiler\Exceptions;

use Tavaan\Exception\TavaanException;

class ProfilerEngineException extends TavaanException
{
    protected const CODE = 9406;
    public const MESSAGE_ID = 'ERR_Profiler';
    protected const DEFAULT_MESSAGE = 'خطای موتور پروفایلر';
}
