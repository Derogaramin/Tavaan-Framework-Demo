<?php

declare(strict_types=1);

namespace Tavaan\Domain;

/**
 * رداکتور پیش‌فرض فیلدهای حساس — حذف payload‌های حساس (DOC-FOLLOWUP-013).
 *
 * کلیدهای payload که با الگوی password|token|secret|hash|api_key|pin تطبیق
 * بخورند را به '[redacted]' جایگزین می‌کند (case-insensitive). رداکتور pure است
 * (آرایهٔ جدید برمی‌گرداند، ورودی دست‌نخورده).
 */
final class SensitiveFieldRedactor implements PayloadRedactorInterface
{
    private const SENSITIVE_PATTERN = '/password|token|secret|hash|api_key|pin/i';

    private const REDACTED = '[redacted]';

    public function redact(string $type, array $payload): array
    {
        unset($type);
        $out = [];
        foreach ($payload as $key => $value) {
            $out[$key] = is_string($key) && preg_match(self::SENSITIVE_PATTERN, $key) === 1
                ? self::REDACTED
                : $value;
        }

        return $out;
    }
}
