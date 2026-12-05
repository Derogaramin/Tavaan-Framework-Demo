<?php

declare(strict_types=1);

namespace Tavaan\Engines\Logger\Exceptions;

use Tavaan\Exception\TavaanException;

class LoggerEngineException extends TavaanException
{
    protected const CODE = 9426;
    public const MESSAGE_ID = 'ERR_Logger';
    protected const DEFAULT_MESSAGE = 'خطای موتور ثبت‌گر';
}
