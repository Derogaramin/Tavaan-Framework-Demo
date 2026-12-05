<?php

declare(strict_types=1);

namespace Tavaan\Engines\Math\Exceptions;

use Tavaan\Exception\TavaanException;

class MathException extends TavaanException
{
    protected const CODE = 9301;
    public const MESSAGE_ID = 'ERR_Math';
    protected const DEFAULT_MESSAGE = 'خطای موتور ریاضیات';
}
