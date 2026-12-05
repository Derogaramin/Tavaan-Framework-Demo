<?php

declare(strict_types=1);

namespace Tavaan\Exception\Infrastructure;

use Tavaan\Exception\Infrastructure\Database;

/**
 * برگهٔ نهایی درخت استثنا: شکست پرس‌وجو — Query failure.
 *
 * کد یکتا: 2202 · شناسهٔ پیام: ERR_DB_QUERY
 */
final class Query extends DatabaseException
{
    protected const CODE = 2202;

    public const MESSAGE_ID = 'ERR_DB_QUERY';

    protected const DEFAULT_MESSAGE = 'شکست پرس‌وجو — Query failure';
}
