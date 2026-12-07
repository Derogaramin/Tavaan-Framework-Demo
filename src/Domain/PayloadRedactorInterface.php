<?php

declare(strict_types=1);

namespace Tavaan\Domain;

/**
 * رداکتور payload رخداد دامنه — حذف فیلدهای حساس پیش از ذخیره/بازارسال (DOC-FOLLOWUP-013).
 *
 * رخدادهایی مانند UserPasswordChanged نباید هش/توکن را در payload برهنه نشت کنند.
 * DomainEventEngine پیش از سپردن به سینک، payload را از رداکتور عبور می‌دهد.
 *
 * پیاده‌سازی پیش‌فرض: SensitiveFieldRedactor (تطبیق password|token|secret|hash|
 * api_key|pin → '[redacted]').
 */
interface PayloadRedactorInterface
{
    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed> payload با فیلدهای حساس جایگزین‌شده
     */
    public function redact(string $type, array $payload): array;
}
