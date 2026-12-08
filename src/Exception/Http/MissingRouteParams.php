<?php

declare(strict_types=1);

namespace Tavaan\Exception\Http;

use Tavaan\Exception\HttpException;

/**
 * برگهٔ نهایی درخت استثنا: پارامتر مسیر ناقص — Missing route parameters.
 *
 * کد یکتا: ۹۲۰۶ · شناسهٔ پیام: ERR_MISSING_ROUTE_PARAMS
 */
final class MissingRouteParams extends HttpException
{
    protected const CODE = 9206;

    public const MESSAGE_ID = 'ERR_MISSING_ROUTE_PARAMS';

    protected const DEFAULT_MESSAGE = 'پارامتر مسیر ناقص — Missing route params';
}
