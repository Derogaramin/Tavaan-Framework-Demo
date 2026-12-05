<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: ContentManagementException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: Publish، Taxonomy، Workflow
 * بازهٔ کد یکتا: 36000–36999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class ContentManagementException extends TavaanException
{
    protected const CODE = 36000;

    public const MESSAGE_ID = 'ERR_CONTENT_MGMT';

    protected const DEFAULT_MESSAGE = 'خطای مدیریت محتوا — Content management error';
}
