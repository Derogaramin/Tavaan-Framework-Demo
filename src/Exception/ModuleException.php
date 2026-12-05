<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: ModuleException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: Install، Activate، Deactivate، Migration، Route
 * بازهٔ کد یکتا: 11000–11999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class ModuleException extends TavaanException
{
    protected const CODE = 11000;

    public const MESSAGE_ID = 'ERR_MODULE';

    protected const DEFAULT_MESSAGE = 'خطای ماژول — Module error';
}
