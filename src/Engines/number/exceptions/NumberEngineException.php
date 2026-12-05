<?php

declare(strict_types=1);

namespace Tavaan\Engines\Number\Exceptions;

use Tavaan\Exception\TavaanException;

class NumberEngineException extends TavaanException
{
    protected const CODE = 9354;
    public const MESSAGE_ID = 'ERR_Number';
    protected const DEFAULT_MESSAGE = 'خطای موتور عدد';
}
