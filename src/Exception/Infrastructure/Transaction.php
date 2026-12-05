<?php

declare(strict_types=1);

namespace Tavaan\Exception\Infrastructure;

use Tavaan\Exception\Infrastructure\Database;

/**
 * برگهٔ نهایی درخت استثنا: شکست تراکنش — Transaction failure.
 *
 * کد یکتا: 2203 · شناسهٔ پیام: ERR_DB_TRANSACTION
 */
final class Transaction extends DatabaseException
{
    protected const CODE = 2203;

    public const MESSAGE_ID = 'ERR_DB_TRANSACTION';

    protected const DEFAULT_MESSAGE = 'شکست تراکنش — Transaction failure';
}
