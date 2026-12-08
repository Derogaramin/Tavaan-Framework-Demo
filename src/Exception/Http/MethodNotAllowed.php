<?php

declare(strict_types=1);

namespace Tavaan\Exception\Http;

use Tavaan\Exception\HttpException;

/**
 * برگهٔ نهایی درخت استثنا: روش مجاز نیست (۴۰۵) — Method not allowed.
 *
 * کد یکتا: ۹۲۰۴ · شناسهٔ پیام: ERR_HTTP_METHOD_NOT_ALLOWED
 */
final class MethodNotAllowed extends HttpException
{
    protected const CODE = 9204;

    public const MESSAGE_ID = 'ERR_HTTP_METHOD_NOT_ALLOWED';

    protected const DEFAULT_MESSAGE = 'روش مجاز نیست — Method not allowed (405)';
}
