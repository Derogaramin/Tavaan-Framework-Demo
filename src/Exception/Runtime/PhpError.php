<?php

declare(strict_types=1);

namespace Tavaan\Exception\Runtime;

use Tavaan\Exception\RuntimeException;

/**
 * برگهٔ نهایی درخت استثنا: خطای خام PHP ترجمه‌شده — Translated raw PHP error.
 *
 * کد یکتا: 9101 · شناسهٔ پیام: ERR_RUNTIME_PHP_ERROR · والد: RuntimeException
 * طبق قاعدهٔ تاکسونومی، استثناهای برگه final هستند.
 */
final class PhpError extends RuntimeException
{
    protected const CODE = 9101;

    public const MESSAGE_ID = 'ERR_RUNTIME_PHP_ERROR';

    protected const DEFAULT_MESSAGE = 'خطای خام PHP ترجمه‌شده — Translated raw PHP error';
}
