<?php

declare(strict_types=1);

namespace Tavaan\Engines\Assertion\Exceptions;

use Tavaan\Exception\TavaanException;

class AssertionEngineException extends TavaanException
{
    protected const CODE = 9498;
    public const MESSAGE_ID = 'ERR_Assertion';
    protected const DEFAULT_MESSAGE = 'خطای موتور ادعا';
}
