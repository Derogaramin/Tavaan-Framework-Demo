<?php

declare(strict_types=1);

namespace Tavaan\Exception\Theme;

use Tavaan\Exception\ThemeException;

/**
 * برگهٔ نهایی درخت استثنا: شکست رندر نما — View render failure.
 *
 * کد یکتا: 14001 · شناسهٔ پیام: ERR_VIEW_RENDER
 */
final class Render extends ThemeException
{
    protected const CODE = 14001;

    public const MESSAGE_ID = 'ERR_VIEW_RENDER';

    protected const DEFAULT_MESSAGE = 'شکست رندر نما — View render failure';
}
