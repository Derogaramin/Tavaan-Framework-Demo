<?php

declare(strict_types=1);

namespace Tavaan\Exception\Infrastructure;

use Tavaan\Exception\Infrastructure\File;

/**
 * برگهٔ نهایی درخت استثنا: خروج از ریشهٔ مجاز مسیر — Path traversal detected.
 *
 * کد یکتا: 2303 · شناسهٔ پیام: ERR_PATH_TRAVERSAL
 */
final class PathTraversal extends FileException
{
    protected const CODE = 2303;

    public const MESSAGE_ID = 'ERR_PATH_TRAVERSAL';

    protected const DEFAULT_MESSAGE = 'خروج از ریشهٔ مجاز مسیر — Path traversal detected';
}
