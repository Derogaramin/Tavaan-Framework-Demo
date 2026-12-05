<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: EngineException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: EngineBoot، EngineShutdown، EngineContract، EngineDependency
 * بازهٔ کد یکتا: 10000–10999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class EngineException extends TavaanException
{
    protected const CODE = 10000;

    public const MESSAGE_ID = 'ERR_ENGINE';

    protected const DEFAULT_MESSAGE = 'خطای موتور — Engine error';
}
