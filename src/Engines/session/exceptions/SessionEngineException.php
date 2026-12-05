<?php

declare(strict_types=1);

namespace Tavaan\Engines\Session\Exceptions;

use Tavaan\Exception\TavaanException;

class SessionEngineException extends TavaanException
{
    protected const CODE = 9494;
    public const MESSAGE_ID = 'ERR_Session';
    protected const DEFAULT_MESSAGE = 'خطای موتور نشست';
}
