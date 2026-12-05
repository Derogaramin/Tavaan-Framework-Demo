<?php

declare(strict_types=1);

namespace Tavaan\Engines\ValueObject\Exceptions;

use Tavaan\Exception\TavaanException;

class ValueObjectEngineException extends TavaanException
{
    protected const CODE = 9409;
    public const MESSAGE_ID = 'ERR_ValueObject';
    protected const DEFAULT_MESSAGE = 'خطای موتور شیء مقدار';
}
