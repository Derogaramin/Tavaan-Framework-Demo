<?php

declare(strict_types=1);

namespace Tavaan\Exception\Infrastructure;

use Tavaan\Exception\InfrastructureException;

/**
 * زیردستهٔ قابل‌گسترش (والد برگه‌ها): خطای پایگاه‌داده — Database error.
 *
 * کد یکتا: 2200 · شناسهٔ پیام: ERR_DATABASE
 */
class Database extends InfrastructureException
{
    protected const CODE = 2200;

    public const MESSAGE_ID = 'ERR_DATABASE';

    protected const DEFAULT_MESSAGE = 'خطای پایگاه‌داده — Database error';
}
