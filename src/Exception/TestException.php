<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: TestException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: TestRunner، Assertion، Mock، Fixture
 * بازهٔ کد یکتا: 25000–25999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class TestException extends TavaanException
{
    protected const CODE = 25000;

    public const MESSAGE_ID = 'ERR_TEST';

    protected const DEFAULT_MESSAGE = 'خطای تست — Test error';
}
