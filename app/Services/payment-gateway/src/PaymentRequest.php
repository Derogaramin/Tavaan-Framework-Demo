<?php

declare(strict_types=1);

namespace Tavaan\Services\PaymentGateway;

/**
 * درخواست پرداخت — تغییرناپذیر.
 *
 * مبلغ (به ریال)، شناسهٔ سفارش، آدرس بازگشت و ارز.
 */
final readonly class PaymentRequest
{
    public function __construct(
        public int $amount,
        public string $orderId,
        public string $callback,
        public string $currency = 'IRR',
    ) {
    }
}
