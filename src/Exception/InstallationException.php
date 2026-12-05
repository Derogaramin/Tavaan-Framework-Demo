<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: InstallationException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: PackageDownload، PackageChecksum، PackageSignature، PackageDeployment
 * بازهٔ کد یکتا: 29000–29999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class InstallationException extends TavaanException
{
    protected const CODE = 29000;

    public const MESSAGE_ID = 'ERR_INSTALLATION';

    protected const DEFAULT_MESSAGE = 'خطای نصب — Installation error';
}
