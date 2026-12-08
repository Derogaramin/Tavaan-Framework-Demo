<?php

declare(strict_types=1);

namespace Tavaan\Engines\Mock;

/**
 * شیء مقدار یک فراخوانی ثبت‌شده روی ماک/اسپای — تغییرناپذیر.
 *
 * نام متد، آرگومان‌ها، مقدار بازگشتی، و شمارهٔ ترتیب فراخوانی را نگه می‌دارد
 * تا ادعاهای قطعی روی ترتیب و آرگومان‌ها ممکن شوند.
 *
 * @param list<mixed> $args
 */
final readonly class MockInvocation
{
    public function __construct(
        public string $method,
        public array $args,
        public mixed $return,
        public int $at,
    ) {
    }
}
