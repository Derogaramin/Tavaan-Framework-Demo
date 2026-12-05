<?php

declare(strict_types=1);

namespace Tavaan\Engines\CodeStyle\Exceptions;

use Tavaan\Exception\TavaanException;

class CodeStyleEngineException extends TavaanException
{
    protected const CODE = 9474;
    public const MESSAGE_ID = 'ERR_CodeStyle';
    protected const DEFAULT_MESSAGE = 'خطای موتور سبک کد';
}
