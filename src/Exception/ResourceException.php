<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: ResourceException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: ResourceNotFound، ResourceUnavailable، ResourcePermission، ResourceDeclaration
 * بازهٔ کد یکتا: 28000–28999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class ResourceException extends TavaanException
{
    protected const CODE = 28000;

    public const MESSAGE_ID = 'ERR_RESOURCE';

    protected const DEFAULT_MESSAGE = 'خطای منبع — Resource error';
}
