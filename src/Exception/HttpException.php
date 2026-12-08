<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: HttpException (HTTP pipeline).
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: NotFound، MethodNotAllowed،
 * HeaderInjection، InvalidStatus، UnknownRoute، OpenRedirect.
 * بازهٔ کد یکتا: ۹۲۰۰–۹۲۹۹ (زیرمجموعهٔ RuntimeException ۹۰۰۰–۹۹۹۹).
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class HttpException extends RuntimeException
{
    protected const CODE = 9200;

    public const MESSAGE_ID = 'ERR_HTTP';

    protected const DEFAULT_MESSAGE = 'خطای HTTP — HTTP error';
}
