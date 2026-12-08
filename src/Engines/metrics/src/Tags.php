<?php

declare(strict_types=1);

namespace Tavaan\Engines\Metrics;

/**
 * برچسب‌های سنجه — شیء مقدار تغییرناپذیر (موتور ۳۴).
 *
 * نگاشت کلید→مقدار تغییرناپذیر با اعتبارسنجی: کلید/مقدار باید `[a-zA-Z0-9_:.-]`
 * و ≤۱۲۸ باشند؛ مقدارِ شبیه‌ایمیل (PII) رد می‌شود تا نشت آدرس/اعتبارنامه از
 * سنجه‌ها بسته شود.
 */
final readonly class Tags
{
    /** @param array<string, string> $map */
    public function __construct(
        public array $map = [],
    ) {}

    /** @param array<string, string> $map */
    public static function fromArray(array $map): self
    {
        $clean = [];
        foreach ($map as $key => $value) {
            $k = (string) $key;
            $v = is_scalar($value) ? (string) $value : '';
            self::assertKey($k);
            self::assertValue($v);
            $clean[$k] = $v;
        }

        return new self($clean);
    }

    public function signature(): string
    {
        $parts = [];
        foreach ($this->map as $k => $v) {
            $parts[] = $k . '=' . $v;
        }
        sort($parts);

        return implode(',', $parts);
    }

    private static function assertKey(string $key): void
    {
        if ($key === '' || strlen($key) > 128 || !preg_match('/^[a-zA-Z0-9_:.-]+$/', $key)) {
            Exceptions\MetricsEngineException::raise(
                'کلید برچسب نامعتبر — invalid tag key: ' . $key,
                ['key' => $key],
            );
        }
    }

    private static function assertValue(string $value): void
    {
        if (strlen($value) > 128) {
            Exceptions\MetricsEngineException::raise(
                'مقدار برچسب بیش از حد بلند — tag value too long',
                ['value' => $value],
            );
        }
        // رد PII شبیه‌ایمیل برای جلوگیری از نشت آدرس از سنجه‌ها.
        if (preg_match('/^[^@\s]+@[^@\s]+\.[^@\s]+$/', $value) || str_contains($value, '@')) {
            Exceptions\MetricsEngineException::raise(
                'مقدار برچسب شبیه PII (ایمیل) — tag value looks like PII',
                ['value' => $value],
            );
        }
    }
}
