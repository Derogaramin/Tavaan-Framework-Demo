<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: MediaLibraryException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: Variant، Library، Access
 * بازهٔ کد یکتا: 38000–38999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class MediaLibraryException extends TavaanException
{
    protected const CODE = 38000;

    public const MESSAGE_ID = 'ERR_MEDIA_LIBRARY';

    protected const DEFAULT_MESSAGE = 'خطای کتابخانهٔ رسانه — Media library error';
}
