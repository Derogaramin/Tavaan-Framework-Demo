<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: InfrastructureException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: Database، ORM، File، Network، Cache، Queue، Session، Process
 * بازهٔ کد یکتا: 2000–2999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class InfrastructureException extends TavaanException
{
    protected const CODE = 2000;

    public const MESSAGE_ID = 'ERR_INFRA';

    protected const DEFAULT_MESSAGE = 'خطای زیرساخت — Infrastructure error';
}
