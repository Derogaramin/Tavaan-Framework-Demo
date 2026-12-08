<?php

declare(strict_types=1);

namespace Tavaan\Engines\Logger;

/**
 * رکورد ثبت — شیء مقدار تغییرناپذیر (موتور ۳۳).
 *
 * level (PSR-3)، message (پیام اصلی)، sanitizedMessage (کنترل‌چارها پاک‌شده
 * برای پرهیز از تزریق خط)، context (پنهان‌شده توسط Redactor)، at (ISO-8601
 * از ClockEngine). خطِ فایل JSON کانونیک از line() ساخته می‌شود.
 *
 * @param array<string, mixed> $context
 */
final readonly class LogEntry
{
    public function __construct(
        public string $level,
        public string $message,
        public string $sanitizedMessage,
        public array $context,
        public string $at,
    ) {}

    /**
     * خطِ فایل JSON کانونیک: level/message(پاک‌شده)/context(پنهان‌شده)/at.
     * کنترل‌چارها از قبل در sanitizedMessage پاک شده‌اند؛ json_encode \n را
     * escape می‌کند تا خط جعل نشود.
     */
    public function line(): string
    {
        $payload = json_encode([
            'level' => $this->level,
            'message' => $this->sanitizedMessage,
            'context' => $this->context,
            'at' => $this->at,
        ], JSON_UNESCAPED_UNICODE) ?: '';

        return $payload . "\n";
    }
}
