<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: ServiceException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: NotFound، Resolve، Contract، Decorator
 * بازهٔ کد یکتا: 13000–13999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class ServiceException extends TavaanException
{
    protected const CODE = 13000;

    public const MESSAGE_ID = 'ERR_SERVICE';

    protected const DEFAULT_MESSAGE = 'خطای سرویس — Service error';
}
