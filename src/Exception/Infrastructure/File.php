<?php

declare(strict_types=1);

namespace Tavaan\Exception\Infrastructure;

use Tavaan\Exception\InfrastructureException;

/**
 * زیردستهٔ قابل‌گسترش (والد برگه‌ها): خطای فایل — File error.
 *
 * کد یکتا: 2300 · شناسهٔ پیام: ERR_FILE
 */
class File extends InfrastructureException
{
    protected const CODE = 2300;

    public const MESSAGE_ID = 'ERR_FILE';

    protected const DEFAULT_MESSAGE = 'خطای فایل — File error';
}
