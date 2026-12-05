<?php

declare(strict_types=1);

namespace Tavaan\Exception\Infrastructure;

use Tavaan\Exception\Infrastructure\File;

/**
 * برگهٔ نهایی درخت استثنا: شکست نوشتن فایل — File write failure.
 *
 * کد یکتا: 2302 · شناسهٔ پیام: ERR_FILE_WRITE
 */
final class FileWrite extends FileException
{
    protected const CODE = 2302;

    public const MESSAGE_ID = 'ERR_FILE_WRITE';

    protected const DEFAULT_MESSAGE = 'شکست نوشتن فایل — File write failure';
}
