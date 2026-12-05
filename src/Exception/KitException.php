<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: KitException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: Install، Activate، Dependency، Order
 * بازهٔ کد یکتا: 15000–15999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class KitException extends TavaanException
{
    protected const CODE = 15000;

    public const MESSAGE_ID = 'ERR_KIT';

    protected const DEFAULT_MESSAGE = 'خطای کیت — Kit error';
}
