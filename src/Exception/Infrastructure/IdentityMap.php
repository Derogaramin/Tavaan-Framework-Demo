<?php

declare(strict_types=1);

namespace Tavaan\Exception\Infrastructure;

use Tavaan\Exception\Infrastructure\Database;

/**
 * برگهٔ نهایی درخت استثنا: تضاد نقشهٔ هویت — Identity map conflict.
 *
 * کد یکتا: 2207 · شناسهٔ پیام: ERR_DB_IDENTITY_MAP
 */
final class IdentityMap extends DatabaseException
{
    protected const CODE = 2207;

    public const MESSAGE_ID = 'ERR_DB_IDENTITY_MAP';

    protected const DEFAULT_MESSAGE = 'تضاد نقشهٔ هویت — Identity map conflict';
}
