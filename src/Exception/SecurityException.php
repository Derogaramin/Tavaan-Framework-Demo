<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: SecurityException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: Encryption، Hashing، Password، Captcha
 * بازهٔ کد یکتا: 20000–20999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class SecurityException extends TavaanException
{
    protected const CODE = 20000;

    public const MESSAGE_ID = 'ERR_SECURITY';

    protected const DEFAULT_MESSAGE = 'خطای امنیتی — Security error';
}
