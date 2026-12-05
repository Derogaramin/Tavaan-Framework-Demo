<?php

declare(strict_types=1);

namespace Tavaan\Engines\Database\Exceptions;

use Tavaan\Exception\TavaanException;

class DatabaseEngineException extends TavaanException
{
    protected const CODE = 9450;
    public const MESSAGE_ID = 'ERR_Database';
    protected const DEFAULT_MESSAGE = 'خطای موتور پایگاه داده';
}
