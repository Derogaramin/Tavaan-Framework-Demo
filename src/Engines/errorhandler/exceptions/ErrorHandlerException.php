<?php

declare(strict_types=1);

namespace Tavaan\Engines\ErrorHandler\Exceptions;

use Tavaan\Exception\TavaanException;

/**
 * ریشهٔ استثناهای موتور ErrorHandler.
 */
class ErrorHandlerException extends TavaanException
{
    protected const CODE = 1001;

    public const MESSAGE_ID = 'ERR_ERRORHANDLER';

    protected const DEFAULT_MESSAGE = 'خطای موتور مدیریت خطا — error handler engine error';
}
