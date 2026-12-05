<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: PersianFirstException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: PersianDate/Number/Payment/Sms/Post
 * بازهٔ کد یکتا: 21000–21999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class PersianFirstException extends TavaanException
{
    protected const CODE = 21000;

    public const MESSAGE_ID = 'ERR_PERSIAN_FIRST';

    protected const DEFAULT_MESSAGE = 'خطای فارسی‌محور — Persian-First error';
}
