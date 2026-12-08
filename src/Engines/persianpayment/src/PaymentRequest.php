<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

/**
 * مقدار-شیء درخواست پرداخت — amountRials، callbackUrl (تأییدشده با allowlist)،
 * orderId، description، driver. حاصل request() درایور.
 */
final readonly class PaymentRequest
{
    public function __construct(
        public int $amountRials,
        public string $callbackUrl,
        public string $orderId,
        public string $description,
        public string $driver,
        public string $transactionId,
        public ?string $redirectUrl,
    ) {
    }
}
