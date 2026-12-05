<?php

declare(strict_types=1);

namespace Tavaan\Engines\Auth\Exceptions;

use Tavaan\Exception\TavaanException;

class AuthEngineException extends TavaanException
{
    protected const CODE = 9482;
    public const MESSAGE_ID = 'ERR_Auth';
    protected const DEFAULT_MESSAGE = 'خطای موتور احراز هویت';
}
