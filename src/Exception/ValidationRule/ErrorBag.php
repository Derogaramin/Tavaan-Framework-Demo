<?php

declare(strict_types=1);

namespace Tavaan\Exception\ValidationRule;

use Tavaan\Exception\ValidationRuleException;

/**
 * برگهٔ نهایی درخت استثنا: کیسهٔ خطا نامعتبر — Invalid error bag.
 *
 * کد یکتا: 33002 · شناسهٔ پیام: ERR_ERROR_BAG
 */
final class ErrorBag extends ValidationRuleException
{
    protected const CODE = 33002;

    public const MESSAGE_ID = 'ERR_ERROR_BAG';

    protected const DEFAULT_MESSAGE = 'کیسهٔ خطا نامعتبر — Invalid error bag';
}
