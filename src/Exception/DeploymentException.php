<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: DeploymentException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: Stage، Build، Release، Rollback
 * بازهٔ کد یکتا: 35000–35999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class DeploymentException extends TavaanException
{
    protected const CODE = 35000;

    public const MESSAGE_ID = 'ERR_DEPLOYMENT';

    protected const DEFAULT_MESSAGE = 'خطای استقرار — Deployment error';
}
