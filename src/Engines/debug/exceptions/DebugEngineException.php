<?php

declare(strict_types=1);

namespace Tavaan\Engines\Debug\Exceptions;

use Tavaan\Exception\TavaanException;

class DebugEngineException extends TavaanException
{
    protected const CODE = 9404;
    public const MESSAGE_ID = 'ERR_Debug';
    protected const DEFAULT_MESSAGE = 'خطای موتور دیباگ';
}
