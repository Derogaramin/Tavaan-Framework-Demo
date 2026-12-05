<?php

declare(strict_types=1);

namespace Tavaan\Engines\ServerPort\Exceptions;

use Tavaan\Exception\TavaanException;

class ServerPortEngineException extends TavaanException
{
    protected const CODE = 9497;
    public const MESSAGE_ID = 'ERR_ServerPort';
    protected const DEFAULT_MESSAGE = 'خطای موتور پورت سرور';
}
