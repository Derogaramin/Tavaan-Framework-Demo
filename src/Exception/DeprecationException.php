<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: DeprecationException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: DynamicProperty، NullableParameter، DeprecatedMethod
 * بازهٔ کد یکتا: 26000–26999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class DeprecationException extends TavaanException
{
    protected const CODE = 26000;

    public const MESSAGE_ID = 'ERR_DEPRECATION';

    protected const DEFAULT_MESSAGE = 'خطای منسوخ‌شدگی — Deprecation error';
}
