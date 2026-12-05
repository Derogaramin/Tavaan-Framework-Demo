<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: VersionException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: VersionMismatch، VersionConflict، VersionDeprecated
 * بازهٔ کد یکتا: 32000–32999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class VersionException extends TavaanException
{
    protected const CODE = 32000;

    public const MESSAGE_ID = 'ERR_VERSION';

    protected const DEFAULT_MESSAGE = 'خطای نسخه — Version error';
}
