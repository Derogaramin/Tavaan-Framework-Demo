<?php

declare(strict_types=1);

namespace Tavaan\Exception\Autoloader;

use Tavaan\Exception\AutoloaderException;

/**
 * برگهٔ نهایی درخت استثنا: کلاس یافت نشد — Class not found.
 *
 * کد یکتا: 18101 · شناسهٔ پیام: ERR_AUTOLOADER_CLASS_NOT_FOUND · والد: AutoloaderException
 * طبق قاعدهٔ تاکسونومی، استثناهای برگه final هستند.
 */
final class ClassNotFound extends AutoloaderException
{
    protected const CODE = 18101;

    public const MESSAGE_ID = 'ERR_AUTOLOADER_CLASS_NOT_FOUND';

    protected const DEFAULT_MESSAGE = 'کلاس یافت نشد — Class not found';
}
