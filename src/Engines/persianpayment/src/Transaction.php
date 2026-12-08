<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

/**
 * مقدار-شیء تراکنش کامل — request + receipt + state (pending/paid/failed).
 */
final class Transaction
{
    public const string STATE_PENDING = 'pending';
    public const string STATE_PAID = 'paid';
    public const string STATE_FAILED = 'failed';

    public function __construct(
        public string $id,
        public PaymentRequest $request,
        public ?PaymentReceipt $receipt = null,
        public string $state = self::STATE_PENDING,
    ) {
    }

    public function withReceipt(PaymentReceipt $receipt): self
    {
        return new self(
            id: $this->id,
            request: $this->request,
            receipt: $receipt,
            state: $receipt->isPaid() ? self::STATE_PAID : self::STATE_FAILED,
        );
    }
}
