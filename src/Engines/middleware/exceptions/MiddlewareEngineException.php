<?php

declare(strict_types=1);

namespace Tavaan\Engines\Middleware\Exceptions;

use Tavaan\Exception\TavaanException;

class MiddlewareEngineException extends TavaanException
{
    protected const CODE = 9462;
    public const MESSAGE_ID = 'ERR_Middleware';
    protected const DEFAULT_MESSAGE = 'خطای موتور میان‌افزار';
}
