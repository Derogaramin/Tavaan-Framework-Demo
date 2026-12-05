<?php

declare(strict_types=1);

namespace Tavaan\Exception\Theme;

use Tavaan\Exception\ThemeException;

/**
 * برگهٔ نهایی درخت استثنا: نما یافت نشد — View not found.
 *
 * کد یکتا: 14002 · شناسهٔ پیام: ERR_VIEW_NOT_FOUND
 */
final class ViewNotFound extends ThemeException
{
    protected const CODE = 14002;

    public const MESSAGE_ID = 'ERR_VIEW_NOT_FOUND';

    protected const DEFAULT_MESSAGE = 'نما یافت نشد — View not found';
}
