<?php

declare(strict_types=1);

namespace Tavaan\Exception\Security;

use Tavaan\Exception\SecurityException;

/**
 * برگهٔ نهایی درخت استثنا: شکست درهم‌سازی — Hashing failure.
 *
 * کد یکتا: 20002 · شناسهٔ پیام: ERR_SEC_HASHING
 */
final class Hashing extends SecurityException
{
    protected const CODE = 20002;

    public const MESSAGE_ID = 'ERR_SEC_HASHING';

    protected const DEFAULT_MESSAGE = 'شکست درهم‌سازی — Hashing failure';
}
