<?php

declare(strict_types=1);

namespace Tavaan\Engines\ErrorHandler\Exceptions;

/**
 * موتور ErrorHandler یافت نشد / نصب نشده.
 */
final class ErrorHandlerNotFound extends ErrorHandlerException
{
    protected const CODE = 1002;

    public const MESSAGE_ID = 'ERR_ERRORHANDLER_NOT_FOUND';

    protected const DEFAULT_MESSAGE = 'موتور مدیریت خطا یافت نشد — error handler not found';
}
