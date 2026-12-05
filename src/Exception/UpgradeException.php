<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: UpgradeException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: UpgradeCompatibility، UpgradeCoexistence، UpgradeRollback
 * بازهٔ کد یکتا: 31000–31999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class UpgradeException extends TavaanException
{
    protected const CODE = 31000;

    public const MESSAGE_ID = 'ERR_UPGRADE';

    protected const DEFAULT_MESSAGE = 'خطای ارتقا — Upgrade error';
}
