<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: ValidationRuleException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: RuleContract، RuleExecution، ErrorBag
 * بازهٔ کد یکتا: 33000–33999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class ValidationRuleException extends TavaanException
{
    protected const CODE = 33000;

    public const MESSAGE_ID = 'ERR_VALIDATION_RULE';

    protected const DEFAULT_MESSAGE = 'خطای قاعدهٔ اعتبارسنجی — Validation rule error';
}
