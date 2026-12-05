<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: RuntimeException (هم‌نام SPL اما در فضای‌نام Tavaan)
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: Http/Cli/Worker، RuntimeProfile، DegradedMode
 * بازهٔ کد یکتا: 9000–9999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class RuntimeException extends TavaanException
{
    protected const CODE = 9000;

    public const MESSAGE_ID = 'ERR_RUNTIME';

    protected const DEFAULT_MESSAGE = 'خطای زمان اجرا — Runtime error';
}
