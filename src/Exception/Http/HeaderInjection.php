<?php

declare(strict_types=1);

namespace Tavaan\Exception\Http;

use Tavaan\Exception\HttpException;

/**
 * برگهٔ نهایی درخت استثنا: تزریق هدر (CRLF) — Header injection (CRLF in header name/value).
 *
 * کد یکتا: ۹۲۰۱ · شناسهٔ پیام: ERR_HEADER_INJECTION
 */
final class HeaderInjection extends HttpException
{
    protected const CODE = 9201;

    public const MESSAGE_ID = 'ERR_HEADER_INJECTION';

    protected const DEFAULT_MESSAGE = 'تزریق هدر — Header injection (CRLF rejected)';
}
