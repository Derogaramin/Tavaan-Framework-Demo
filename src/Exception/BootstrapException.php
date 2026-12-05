<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: BootstrapException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: BootstrapPhase، BootstrapDependency، BootstrapEnvironment
 * بازهٔ کد یکتا: 24000–24999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class BootstrapException extends TavaanException
{
    protected const CODE = 24000;

    public const MESSAGE_ID = 'ERR_BOOTSTRAP';

    protected const DEFAULT_MESSAGE = 'خطای بوت‌استرپ — Bootstrap error';
}
