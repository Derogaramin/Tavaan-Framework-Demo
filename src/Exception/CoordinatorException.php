<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: CoordinatorException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: Architecture/RoleLevel/Event/Service/Manifest/Resource/Runtime
 * بازهٔ کد یکتا: 16000–16999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class CoordinatorException extends TavaanException
{
    protected const CODE = 16000;

    public const MESSAGE_ID = 'ERR_COORDINATOR';

    protected const DEFAULT_MESSAGE = 'خطای هماهنگ‌کننده — Coordinator error';
}
