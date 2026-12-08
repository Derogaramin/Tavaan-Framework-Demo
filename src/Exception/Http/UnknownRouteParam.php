<?php

declare(strict_types=1);

namespace Tavaan\Exception\Http;

use Tavaan\Exception\HttpException;

/**
 * برگهٔ نهایی درخت استثنا: پارامتر مسیر ناشناخته — Unknown route parameter.
 *
 * کد یکتا: ۹۲۰۷ · شناسهٔ پیام: ERR_UNKNOWN_ROUTE_PARAM
 */
final class UnknownRouteParam extends HttpException
{
    protected const CODE = 9207;

    public const MESSAGE_ID = 'ERR_UNKNOWN_ROUTE_PARAM';

    protected const DEFAULT_MESSAGE = 'پارامتر مسیر ناشناخته — Unknown route param';
}
