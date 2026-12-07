<?php

declare(strict_types=1);

namespace Tavaan\Engines\Rbac;

/**
 * نقش RBAC — شیء مقدار تغییرناپذیر (cross-group D، موتور ۲۵).
 *
 * مجوزهای مجاز (allows) و ردشده (denies) جدا شده‌اند تا deny-precedence
 * صریح باشد: deny همواره بر allow برتری دارد (deny-wins). inherits فهرست
 * نقش‌های والد برای ارث‌بری بازگشتی است.
 */
final readonly class RbacRole
{
    /**
     * @param string $name      نام نقش یکتا
     * @param list<string> $allows   مجوزهای مجاز مستقیم
     * @param list<string> $denies   مجوزهای ردشده (deny-precedence)
     * @param list<string> $inherits نقش‌های والد برای ارث‌بری
     */
    public function __construct(
        public string $name,
        public array $allows = [],
        public array $denies = [],
        public array $inherits = [],
    ) {
        if ($this->name === '') {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise(
                'نام نقش خالی است — role name must not be empty',
                [],
            );
        }
    }
}
