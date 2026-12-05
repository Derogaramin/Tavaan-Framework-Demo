<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: CompatibilityException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: PhpVersion، ContractVersion، ComponentVersion
 * بازهٔ کد یکتا: 27000–27999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class CompatibilityException extends TavaanException
{
    protected const CODE = 27000;

    public const MESSAGE_ID = 'ERR_COMPATIBILITY';

    protected const DEFAULT_MESSAGE = 'خطای سازگاری — Compatibility error';
}
