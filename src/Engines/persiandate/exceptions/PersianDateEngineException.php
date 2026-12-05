<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianDate\Exceptions;

use Tavaan\Exception\TavaanException;

class PersianDateEngineException extends TavaanException
{
    protected const CODE = 9442;
    public const MESSAGE_ID = 'ERR_PersianDate';
    protected const DEFAULT_MESSAGE = 'خطای موتور تقویم جلالی';
}
