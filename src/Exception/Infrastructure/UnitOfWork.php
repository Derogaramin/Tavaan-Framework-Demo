<?php

declare(strict_types=1);

namespace Tavaan\Exception\Infrastructure;

use Tavaan\Exception\Infrastructure\Database;

/**
 * برگهٔ نهایی درخت استثنا: شکست واحد کار — Unit of work failure.
 *
 * کد یکتا: 2208 · شناسهٔ پیام: ERR_DB_UNIT_OF_WORK
 */
final class UnitOfWork extends DatabaseException
{
    protected const CODE = 2208;

    public const MESSAGE_ID = 'ERR_DB_UNIT_OF_WORK';

    protected const DEFAULT_MESSAGE = 'شکست واحد کار — Unit of work failure';
}
