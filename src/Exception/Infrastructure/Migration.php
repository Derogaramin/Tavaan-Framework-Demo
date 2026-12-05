<?php

declare(strict_types=1);

namespace Tavaan\Exception\Infrastructure;

use Tavaan\Exception\Infrastructure\Database;

/**
 * برگهٔ نهایی درخت استثنا: شکست مهاجرت — Migration failure.
 *
 * کد یکتا: 2204 · شناسهٔ پیام: ERR_DB_MIGRATION
 */
final class Migration extends DatabaseException
{
    protected const CODE = 2204;

    public const MESSAGE_ID = 'ERR_DB_MIGRATION';

    protected const DEFAULT_MESSAGE = 'شکست مهاجرت — Migration failure';
}
