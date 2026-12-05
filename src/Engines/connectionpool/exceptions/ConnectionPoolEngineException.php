<?php

declare(strict_types=1);

namespace Tavaan\Engines\ConnectionPool\Exceptions;

use Tavaan\Exception\TavaanException;

class ConnectionPoolEngineException extends TavaanException
{
    protected const CODE = 9449;
    public const MESSAGE_ID = 'ERR_ConnectionPool';
    protected const DEFAULT_MESSAGE = 'خطای موتور استخر اتصال';
}
