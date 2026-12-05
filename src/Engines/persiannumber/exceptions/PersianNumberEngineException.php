<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianNumber\Exceptions;

use Tavaan\Exception\TavaanException;

class PersianNumberEngineException extends TavaanException
{
    protected const CODE = 9443;
    public const MESSAGE_ID = 'ERR_PersianNumber';
    protected const DEFAULT_MESSAGE = 'خطای موتور اعداد فارسی';
}
