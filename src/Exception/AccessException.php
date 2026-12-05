<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: AccessException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: Authentication، Authorization، CSRF، RateLimit
 * بازهٔ کد یکتا: 4000–4999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class AccessException extends TavaanException
{
    protected const CODE = 4000;

    public const MESSAGE_ID = 'ERR_ACCESS';

    protected const DEFAULT_MESSAGE = 'خطای دسترسی — Access error';
}
