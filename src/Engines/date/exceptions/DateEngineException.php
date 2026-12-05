<?php

declare(strict_types=1);

namespace Tavaan\Engines\Date\Exceptions;

use Tavaan\Exception\TavaanException;

class DateEngineException extends TavaanException
{
    protected const CODE = 9355;
    public const MESSAGE_ID = 'ERR_Date';
    protected const DEFAULT_MESSAGE = 'خطای موتور تاریخ';
}
