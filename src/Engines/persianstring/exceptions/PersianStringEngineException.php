<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianString\Exceptions;

use Tavaan\Exception\TavaanException;

class PersianStringEngineException extends TavaanException
{
    protected const CODE = 9447;
    public const MESSAGE_ID = 'ERR_PersianString';
    protected const DEFAULT_MESSAGE = 'خطای موتور رشتهٔ فارسی';
}
