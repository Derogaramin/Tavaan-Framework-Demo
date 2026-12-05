<?php

declare(strict_types=1);

namespace Tavaan\Exception\Access;

use Tavaan\Exception\AccessException;

/**
 * برگهٔ نهایی درخت استثنا: توکن CSRF نامعتبر — Invalid CSRF token.
 *
 * کد یکتا: 4103 · شناسهٔ پیام: ERR_CSRF
 */
final class Csrf extends AccessException
{
    protected const CODE = 4103;

    public const MESSAGE_ID = 'ERR_CSRF';

    protected const DEFAULT_MESSAGE = 'توکن CSRF نامعتبر — Invalid CSRF token';
}
