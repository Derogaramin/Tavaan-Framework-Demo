<?php

declare(strict_types=1);

namespace Tavaan\Exception\Access;

use Tavaan\Exception\AccessException;

/**
 * برگهٔ نهایی درخت استثنا: اعتبارنامه نامعتبر — Invalid credentials.
 *
 * کد یکتا: 4101 · شناسهٔ پیام: ERR_AUTH_INVALID_CREDENTIALS
 */
final class InvalidCredentials extends AccessException
{
    protected const CODE = 4101;

    public const MESSAGE_ID = 'ERR_AUTH_INVALID_CREDENTIALS';

    protected const DEFAULT_MESSAGE = 'اعتبارنامه نامعتبر — Invalid credentials';
}
