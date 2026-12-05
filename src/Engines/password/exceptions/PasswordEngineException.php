<?php

declare(strict_types=1);

namespace Tavaan\Engines\Password\Exceptions;

use Tavaan\Exception\TavaanException;

class PasswordEngineException extends TavaanException
{
    protected const CODE = 9489;
    public const MESSAGE_ID = 'ERR_Password';
    protected const DEFAULT_MESSAGE = 'خطای موتور رمز عبور';
}
