<?php

declare(strict_types=1);

namespace Tavaan\Engines\Arr\Exceptions;

use Tavaan\Exception\TavaanException;

class ArrayEngineException extends TavaanException
{
    protected const CODE = 9502;
    public const MESSAGE_ID = 'ERR_Arr';
    protected const DEFAULT_MESSAGE = 'خطای موتور آرایه';
}
