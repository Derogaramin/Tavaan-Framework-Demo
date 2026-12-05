<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: ContainerException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: BindingNotFound، BindingCycle، BindingResolution، BindingInstantiation
 * بازهٔ کد یکتا: 17000–17999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class ContainerException extends TavaanException
{
    protected const CODE = 17000;

    public const MESSAGE_ID = 'ERR_CONTAINER';

    protected const DEFAULT_MESSAGE = 'خطای ظرف تزریق — Container error';
}
