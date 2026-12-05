<?php

declare(strict_types=1);

namespace Tavaan\Exception\Security;

use Tavaan\Exception\SecurityException;

/**
 * برگهٔ نهایی درخت استثنا: شکست رمز عبور — Password failure.
 *
 * کد یکتا: 20003 · شناسهٔ پیام: ERR_SEC_PASSWORD
 */
final class Password extends SecurityException
{
    protected const CODE = 20003;

    public const MESSAGE_ID = 'ERR_SEC_PASSWORD';

    protected const DEFAULT_MESSAGE = 'شکست رمز عبور — Password failure';
}
