<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianValidation\Exceptions;

use Tavaan\Exception\TavaanException;

class PersianValidationEngineException extends TavaanException
{
    protected const CODE = 9448;
    public const MESSAGE_ID = 'ERR_PersianValidation';
    protected const DEFAULT_MESSAGE = 'خطای موتور اعتبارسنجی فارسی';
}
