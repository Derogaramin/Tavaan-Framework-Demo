<?php

declare(strict_types=1);

namespace Tavaan\Exception\Infrastructure;

use Tavaan\Exception\Infrastructure\Database;

/**
 * برگهٔ نهایی درخت استثنا: شکست اتصال پایگاه‌داده — Database connection failure.
 *
 * کد یکتا: 2201 · شناسهٔ پیام: ERR_DB_CONNECTION
 */
final class Connection extends DatabaseException
{
    protected const CODE = 2201;

    public const MESSAGE_ID = 'ERR_DB_CONNECTION';

    protected const DEFAULT_MESSAGE = 'شکست اتصال پایگاه‌داده — Database connection failure';
}
