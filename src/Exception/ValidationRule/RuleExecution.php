<?php

declare(strict_types=1);

namespace Tavaan\Exception\ValidationRule;

use Tavaan\Exception\ValidationRuleException;

/**
 * برگهٔ نهایی درخت استثنا: شکست اجرای قاعدهٔ اعتبارسنجی — Validation rule execution failure.
 *
 * کد یکتا: 33001 · شناسهٔ پیام: ERR_RULE_EXECUTION
 */
final class RuleExecution extends ValidationRuleException
{
    protected const CODE = 33001;

    public const MESSAGE_ID = 'ERR_RULE_EXECUTION';

    protected const DEFAULT_MESSAGE = 'شکست اجرای قاعدهٔ اعتبارسنجی — Validation rule execution failure';
}
