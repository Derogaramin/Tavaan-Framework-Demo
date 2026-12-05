<?php

declare(strict_types=1);

namespace Tavaan\Engines\Clock\Exceptions;

use Tavaan\Exception\TavaanException;

class ClockException extends TavaanException
{
    protected const CODE = 9300;
    public const MESSAGE_ID = 'ERR_Clock';
    protected const DEFAULT_MESSAGE = 'خطای موتور ساعت';
}
