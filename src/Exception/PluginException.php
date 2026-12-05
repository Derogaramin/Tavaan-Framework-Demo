<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: PluginException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: Install، Activate، Hook، Compatibility
 * بازهٔ کد یکتا: 12000–12999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class PluginException extends TavaanException
{
    protected const CODE = 12000;

    public const MESSAGE_ID = 'ERR_PLUGIN';

    protected const DEFAULT_MESSAGE = 'خطای پلاگین — Plugin error';
}
