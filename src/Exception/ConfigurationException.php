<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: ConfigurationException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: ConfigNotFound، ConfigInvalid، SecretNotFound
 * بازهٔ کد یکتا: 5000–5999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class ConfigurationException extends TavaanException
{
    protected const CODE = 5000;

    public const MESSAGE_ID = 'ERR_CONFIG';

    protected const DEFAULT_MESSAGE = 'خطای پیکربندی — Configuration error';
}
