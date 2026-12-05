<?php

declare(strict_types=1);

namespace Tavaan\Exception\Infrastructure;

use Tavaan\Exception\Infrastructure\File;

/**
 * برگهٔ نهایی درخت استثنا: فایل یافت نشد — File not found.
 *
 * کد یکتا: 2301 · شناسهٔ پیام: ERR_FILE_NOT_FOUND
 */
final class FileNotFound extends FileException
{
    protected const CODE = 2301;

    public const MESSAGE_ID = 'ERR_FILE_NOT_FOUND';

    protected const DEFAULT_MESSAGE = 'فایل یافت نشد — File not found';
}
