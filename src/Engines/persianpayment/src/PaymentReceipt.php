<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

/**
 * مقدار-شیء رسید پرداخت تأییدشده — status (paid/failed)، verifiedAmount
 * (مقایسه با expectedAmount)، refId (کد پیگیری دروازه)، paidAt (از Clock).
 */
final readonly class PaymentReceipt
{
    public const string STATUS_PAID = 'paid';
    public const string STATUS_FAILED = 'failed';

    public function __construct(
        public string $status,
        public int $verifiedAmount,
        public ?string $refId,
        public \DateTimeImmutable $paidAt,
    ) {
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }
}
