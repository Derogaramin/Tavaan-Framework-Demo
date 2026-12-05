<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms\Exceptions;

use Tavaan\Exception\TavaanException;

class PersianSmsEngineException extends TavaanException
{
    protected const CODE = 9446;
    public const MESSAGE_ID = 'ERR_PersianSms';
    protected const DEFAULT_MESSAGE = 'خطای موتور پیامک فارسی';
}
