<?php

declare(strict_types=1);

namespace Tavaan\Exception\Access;

use Tavaan\Exception\AccessException;

/**
 * برگهٔ نهایی درخت استثنا: از حد مجاز درخواست گذشت — Rate limit exceeded.
 *
 * کد یکتا: 4104 · شناسهٔ پیام: ERR_RATE_LIMIT
 */
final class RateLimit extends AccessException
{
    protected const CODE = 4104;

    public const MESSAGE_ID = 'ERR_RATE_LIMIT';

    protected const DEFAULT_MESSAGE = 'از حد مجاز درخواست گذشت — Rate limit exceeded';
}
