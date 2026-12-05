<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: RollbackException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: RollbackPartial، RollbackFailed
 * بازهٔ کد یکتا: 30000–30999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class RollbackException extends TavaanException
{
    protected const CODE = 30000;

    public const MESSAGE_ID = 'ERR_ROLLBACK';

    protected const DEFAULT_MESSAGE = 'خطای بازگردانی — Rollback error';
}
