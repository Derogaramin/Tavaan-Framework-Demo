<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: CliException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: CommandNotFound، CommandExecution، CommandArgument
 * بازهٔ کد یکتا: 22000–22999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class CliException extends TavaanException
{
    protected const CODE = 22000;

    public const MESSAGE_ID = 'ERR_CLI';

    protected const DEFAULT_MESSAGE = 'خطای CLI — CLI error';
}
