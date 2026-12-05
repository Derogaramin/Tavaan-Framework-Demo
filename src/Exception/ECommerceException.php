<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * دستهٔ استثنای سطح‌بالا: ECommerceException
 *
 * طبق تاکسونومی بخش ۰۹-استثناها؛ زیرکلاس‌های نمونه: Checkout، Inventory، Invoice
 * بازهٔ کد یکتا: 37000–37999
 *
 * این کلاس «پایه» است (طبق قاعدهٔ تاکسونومی، برگه‌ها final و دسته‌های سطح‌بالا قابل‌گسترش‌اند).
 */
class ECommerceException extends TavaanException
{
    protected const CODE = 37000;

    public const MESSAGE_ID = 'ERR_ECOMMERCE';

    protected const DEFAULT_MESSAGE = 'خطای فروشگاه‌سازی — E-Commerce error';
}
