<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: AutoloaderException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: ClassNotFound، ClassMap، Psr4
 * بازهٔ کد یکتا: 18000–18999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class AutoloaderException extends TavaanException
{
    protected const CODE = 18000;

    public const MESSAGE_ID = 'ERR_AUTOLOADER';

    protected const DEFAULT_MESSAGE = 'خطای بارگذار خودکار — Autoloader error';
}
