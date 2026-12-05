<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: DomainException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: Aggregate، ValueObject، BusinessRule، DomainEvent
 * بازهٔ کد یکتا: 1000–1999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class DomainException extends TavaanException
{
    protected const CODE = 1000;

    public const MESSAGE_ID = 'ERR_DOMAIN';

    protected const DEFAULT_MESSAGE = 'خطای دامنه — Domain error';
}
