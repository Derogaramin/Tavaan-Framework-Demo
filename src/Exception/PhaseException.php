<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: PhaseException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: PhaseViolation، PhaseOrder، PhaseBoot
 * بازهٔ کد یکتا: 8000–8999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class PhaseException extends TavaanException
{
    protected const CODE = 8000;

    public const MESSAGE_ID = 'ERR_PHASE';

    protected const DEFAULT_MESSAGE = 'نقض فاز — Phase violation';
}
