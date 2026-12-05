<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: ValidationException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: Input، Persian (NationalId/IBAN/BankCard/PostalCode/CompanyId)، Schema
 * بازهٔ کد یکتا: 3000–3999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class ValidationException extends TavaanException
{
    protected const CODE = 3000;

    public const MESSAGE_ID = 'ERR_VALIDATION';

    protected const DEFAULT_MESSAGE = 'خطای اعتبارسنجی — Validation error';
}
