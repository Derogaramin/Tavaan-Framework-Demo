<?php

declare(strict_types=1);

namespace Tavaan\Domain;

/**
 * رداکتور پیش‌فرض فیلدهای حساس — حذف payload‌های حساس (DOC-FOLLOWUP-013).
 *
 * کلیدهای payload که با الگوی password|token|secret|hash|api_key|pin تطبیق
 * بخورند را به '[redacted]' جایگزین می‌کند (case-insensitive). رداکتور pure است
 * (آرایهٔ جدید برمی‌گرداند، ورودی دست‌نخورده).
 *
 * M-2 (گروه ۵b دور ۲، رفع نشت data-leak via nested payload): redact() اکنون
 * به‌صورت بازگشتی وارد مقادیر آرایه‌ای می‌شود تا کلیدهای حساس تودرتو (مانند
 * ['user' => ['password' => 'secret']]) نیز رداکت شوند. یک محدودیت عمق
 * (MAX_DEPTH) از تودرتوهای بیمارگونه جلوگیری می‌کند. ترتیب شاخه‌ها: اگر مقدار
 * آرایه باشد → بازگشت؛ وگرنه اگر کلید حساس باشد → '[redacted]'؛ وگرنه نگه‌داری.
 */
final class SensitiveFieldRedactor implements PayloadRedactorInterface
{
    private const SENSITIVE_PATTERN = '/password|token|secret|hash|api_key|pin/i';

    private const REDACTED = '[redacted]';

    /** حداکثر عمق بازگشت برای جلوگیری از تودرتوهای بیمارگونه. */
    private const MAX_DEPTH = 10;

    public function redact(string $type, array $payload): array
    {
        unset($type);

        return $this->redactRecursive($payload, 0);
    }

    /**
     * بازگشتِ رداکت روی مقادیر آرایه‌ای تودرتو.
     *
     * @param array<string|int, mixed> $payload
     * @return array<string|int, mixed>
     */
    private function redactRecursive(array $payload, int $depth): array
    {
        if ($depth > self::MAX_DEPTH) {
            // عمق بیمارگونه: همان‌طور که‌هست برمی‌گردد (بدون بازگشت بی‌پایان).
            return $payload;
        }
        $out = [];
        foreach ($payload as $key => $value) {
            if (is_array($value)) {
                $out[$key] = $this->redactRecursive($value, $depth + 1);
                continue;
            }
            $out[$key] = is_string($key) && preg_match(self::SENSITIVE_PATTERN, $key) === 1
                ? self::REDACTED
                : $value;
        }

        return $out;
    }
}
