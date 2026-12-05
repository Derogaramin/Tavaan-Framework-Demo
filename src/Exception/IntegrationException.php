<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: IntegrationException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: Api، Webhook، Signature، Retry، Async، WebhookDuplicate
 * بازهٔ کد یکتا: 34000–34999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class IntegrationException extends TavaanException
{
    protected const CODE = 34000;

    public const MESSAGE_ID = 'ERR_INTEGRATION';

    protected const DEFAULT_MESSAGE = 'خطای یکپارچه‌سازی — Integration error';
}
