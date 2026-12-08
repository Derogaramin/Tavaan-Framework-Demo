<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms;

/**
 * مقدار-شیء نتیجهٔ ارسال پیامک — messageId/status/cost/segments.
 */
final readonly class SmsResult
{
    public const string STATUS_SENT = 'sent';
    public const string STATUS_THROTTLED = 'throttled';
    public const string STATUS_REJECTED = 'rejected';

    public function __construct(
        public string $status,
        public ?string $messageId,
        public int $cost,
        public int $segments,
    ) {
    }

    public function isSent(): bool
    {
        return $this->status === self::STATUS_SENT;
    }
}
