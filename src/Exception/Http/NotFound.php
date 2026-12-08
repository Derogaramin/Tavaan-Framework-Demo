<?php

declare(strict_types=1);

namespace Tavaan\Exception\Http;

use Tavaan\Exception\HttpException;

/**
 * برگهٔ نهایی درخت استثنا: مسیر یافت نشد (۴۰۴) — Route/path not found.
 *
 * کد یکتا: ۹۲۰۳ · شناسهٔ پیام: ERR_HTTP_NOT_FOUND
 */
final class NotFound extends HttpException
{
    protected const CODE = 9203;

    public const MESSAGE_ID = 'ERR_HTTP_NOT_FOUND';

    protected const DEFAULT_MESSAGE = 'مسیر یافت نشد — Not found (404)';
}
