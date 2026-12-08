<?php

declare(strict_types=1);

namespace Tavaan\Exception\Http;

use Tavaan\Exception\HttpException;

/**
 * برگهٔ نهایی درخت استثنا: کد وضعیت HTTP نامعتبر — Invalid HTTP status code.
 *
 * کد یکتا: ۹۲۰۲ · شناسهٔ پیام: ERR_HTTP_STATUS
 */
final class InvalidStatus extends HttpException
{
    protected const CODE = 9202;

    public const MESSAGE_ID = 'ERR_HTTP_STATUS';

    protected const DEFAULT_MESSAGE = 'کد وضعیت HTTP نامعتبر — Invalid HTTP status code';
}
