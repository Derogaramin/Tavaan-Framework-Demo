<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPost\Exceptions;

use Tavaan\Exception\TavaanException;

class PersianPostEngineException extends TavaanException
{
    protected const CODE = 9445;
    public const MESSAGE_ID = 'ERR_PersianPost';
    protected const DEFAULT_MESSAGE = 'خطای موتور پست فارسی';
}
