<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: WorkerException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: WorkerStart، WorkerLoop، WorkerStop
 * بازهٔ کد یکتا: 23000–23999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class WorkerException extends TavaanException
{
    protected const CODE = 23000;

    public const MESSAGE_ID = 'ERR_WORKER';

    protected const DEFAULT_MESSAGE = 'خطای کارگر — Worker error';
}
