<?php

declare(strict_types=1);

namespace Tavaan\Exception\Http;

use Tavaan\Exception\HttpException;

/**
 * برگهٔ نهایی درخت استثنا: نام مسیر ناشناخته — Unknown named route.
 *
 * کد یکتا: ۹۲۰۵ · شناسهٔ پیام: ERR_UNKNOWN_ROUTE
 */
final class UnknownRoute extends HttpException
{
    protected const CODE = 9205;

    public const MESSAGE_ID = 'ERR_UNKNOWN_ROUTE';

    protected const DEFAULT_MESSAGE = 'نام مسیر ناشناخته — Unknown route name';
}
