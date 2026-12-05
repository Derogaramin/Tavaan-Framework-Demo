<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: ManifestException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: NotFound، Invalid، Schema، Conflict، Version
 * بازهٔ کد یکتا: 6000–6999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class ManifestException extends TavaanException
{
    protected const CODE = 6000;

    public const MESSAGE_ID = 'ERR_MANIFEST';

    protected const DEFAULT_MESSAGE = 'خطای مانیفست — Manifest error';
}
