<?php

declare(strict_types=1);

namespace Tavaan\Exception\Access;

use Tavaan\Exception\AccessException;

/**
 * برگهٔ نهایی درخت استثنا: حساب قفل است — Account locked.
 *
 * کد یکتا: 4102 · شناسهٔ پیام: ERR_AUTH_ACCOUNT_LOCKED
 */
final class AccountLocked extends AccessException
{
    protected const CODE = 4102;

    public const MESSAGE_ID = 'ERR_AUTH_ACCOUNT_LOCKED';

    protected const DEFAULT_MESSAGE = 'حساب قفل است — Account locked';
}
