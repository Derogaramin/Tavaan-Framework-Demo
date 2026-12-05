<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: ThemeException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: NotFound، Render، Asset، Parent
 * بازهٔ کد یکتا: 14000–14999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class ThemeException extends TavaanException
{
    protected const CODE = 14000;

    public const MESSAGE_ID = 'ERR_THEME';

    protected const DEFAULT_MESSAGE = 'خطای تم — Theme error';
}
