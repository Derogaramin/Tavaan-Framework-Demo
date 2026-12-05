<?php

declare(strict_types=1);

namespace Tavaan\Engines\Router\Exceptions;

use Tavaan\Exception\TavaanException;

class RouterEngineException extends TavaanException
{
    protected const CODE = 9465;
    public const MESSAGE_ID = 'ERR_Router';
    protected const DEFAULT_MESSAGE = 'خطای موتور مسیریاب';
}
