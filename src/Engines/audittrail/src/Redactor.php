<?php

declare(strict_types=1);

namespace Tavaan\Engines\AuditTrail;

/**
 * ویراستار رکورد ممیزی — شیء مقدار تغییرناپذیر (موتور ۳۶).
 *
 * کلیدهای بار حساس (password، secret، token، authorization، cookie) را در
 * رکورد ممیزی پنهان می‌کند تا نشت اعتبارنامه‌ها از زنجیرهٔ ممیزی بسته شود.
 * بازگشت بازگشتی روی آرایه‌های تودرتو؛ مقدارِ کلیدِ منطبق → '[REDACTED]'.
 */
final readonly class Redactor
{
    /** @var list<string> فهرست کلیدهای حساس (lowercase) */
    public const DEFAULT_DENYLIST = ['password', 'secret', 'token', 'authorization', 'cookie'];

    /**
     * @param list<string> $denylist فهرست کلیدهای حساس (case-insensitive)
     */
    public function __construct(
        public array $denylist = self::DEFAULT_DENYLIST,
    ) {}

    /**
     * پنهان‌کردن کلیدهای حساس در بار (بازگشتی روی آرایه‌های تودرتو).
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function redact(array $payload): array
    {
        $out = [];
        foreach ($payload as $key => $value) {
            if ($this->isSensitive((string) $key)) {
                $out[$key] = '[REDACTED]';
                continue;
            }
            $out[$key] = is_array($value) ? $this->redact($value) : $value;
        }

        return $out;
    }

    /** آیا کلید حساس است؟ (case-insensitive، مطابقت دقیق یا شامل‌بودن) */
    private function isSensitive(string $key): bool
    {
        $lower = strtolower($key);
        foreach ($this->denylist as $term) {
            if ($lower === $term || str_contains($lower, strtolower($term))) {
                return true;
            }
        }

        return false;
    }
}
