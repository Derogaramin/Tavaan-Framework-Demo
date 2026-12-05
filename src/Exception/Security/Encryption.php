<?php

declare(strict_types=1);

namespace Tavaan\Exception\Security;

use Tavaan\Exception\SecurityException;

/**
 * برگهٔ نهایی درخت استثنا: شکست رمزنگاری — Encryption failure.
 *
 * کد یکتا: 20001 · شناسهٔ پیام: ERR_SEC_ENCRYPTION
 */
final class Encryption extends SecurityException
{
    protected const CODE = 20001;

    public const MESSAGE_ID = 'ERR_SEC_ENCRYPTION';

    protected const DEFAULT_MESSAGE = 'شکست رمزنگاری — Encryption failure';
}
