<?php

declare(strict_types=1);

namespace Tavaan\Exception\Security;

use Tavaan\Exception\SecurityException;

/**
 * برگهٔ نهایی درخت استثنا: شکست کپچا — Captcha failure.
 *
 * کد یکتا: 20004 · شناسهٔ پیام: ERR_SEC_CAPTCHA
 */
final class Captcha extends SecurityException
{
    protected const CODE = 20004;

    public const MESSAGE_ID = 'ERR_SEC_CAPTCHA';

    protected const DEFAULT_MESSAGE = 'شکست کپچا — Captcha failure';
}
