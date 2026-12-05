<?php

declare(strict_types=1);

namespace Tavaan\Engines\ErrorHandler;

/**
 * کارخانهٔ موتور ErrorHandler — ساخت از گزینهٔ‌ها.
 */
final class ErrorHandlerFactory
{
    public static function create(?ErrorHandlerOptions $options = null): ErrorHandler
    {
        return new ErrorHandler($options ?? new ErrorHandlerOptions());
    }
}
