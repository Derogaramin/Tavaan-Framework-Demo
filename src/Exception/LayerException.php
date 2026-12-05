<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: LayerException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: LayerViolation، LayerCycle، LayerDependency
 * بازهٔ کد یکتا: 7000–7999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class LayerException extends TavaanException
{
    protected const CODE = 7000;

    public const MESSAGE_ID = 'ERR_LAYER';

    protected const DEFAULT_MESSAGE = 'نقض لایه‌بندی — Layer violation';
}
