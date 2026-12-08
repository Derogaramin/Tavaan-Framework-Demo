<?php

declare(strict_types=1);

namespace Tavaan\Exception\Http;

use Tavaan\Exception\HttpException;

/**
 * برگهٔ نهایی درخت استثنا: بازهدایت باز (open redirect) — Open redirect rejected.
 *
 * کد یکتا: ۹۲۰۸ · شناسهٔ پیام: ERR_OPEN_REDIRECT
 */
final class OpenRedirect extends HttpException
{
    protected const CODE = 9208;

    public const MESSAGE_ID = 'ERR_OPEN_REDIRECT';

    protected const DEFAULT_MESSAGE = 'بازهدایت باز رد شد — Open redirect rejected';
}
