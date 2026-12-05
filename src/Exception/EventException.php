<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: EventException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: Publish، Subscribe، Schema، Dispatch
 * بازهٔ کد یکتا: 19000–19999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class EventException extends TavaanException
{
    protected const CODE = 19000;

    public const MESSAGE_ID = 'ERR_EVENT';

    protected const DEFAULT_MESSAGE = 'خطای رویداد — Event error';
}
