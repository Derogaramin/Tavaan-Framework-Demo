<?php

declare(strict_types=1);

namespace Tavaan\Engines\Assertion;

/**
 * شیء مقدار شکست ادعا — تغییرناپذیر.
 *
 * زمینهٔ یک ادعای ناموفق را با مقدار انتظاری، مقدار واقعی، عملگر، و مکان
 * فیلی فراخوان نگه می‌دارد تا پیام استثنای دوزبانه و گزارش CI ساختاریافته
 * ساخته شود. هرگز رشتهٔ خام کاربر را بدون پاک‌سازی شامل نمی‌شود.
 */
final readonly class AssertionFailure
{
    public function __construct(
        public string $message,
        public mixed $expected = null,
        public mixed $actual = null,
        public string $operator = '==',
        public string $file = '',
        public int $line = 0,
    ) {
    }

    /** برابر سازی مقادیر به رشتهٔ قابل‌نمایش امن (هرگز آرایه/شیء خام). */
    public function describe(): string
    {
        return sprintf(
            'expected %s, got %s',
            $this->stringify($this->expected),
            $this->stringify($this->actual),
        );
    }

    private function stringify(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_scalar($value)) {
            return var_export($value, true);
        }

        return match (true) {
            is_array($value) => 'array(' . count($value) . ')',
            is_object($value) => 'instance(' . get_class($value) . ')',
            default => 'unknown',
        };
    }
}
