<?php

declare(strict_types=1);

namespace Tavaan\Services\PaymentGateway;

use Tavaan\Services\PaymentGateway\Enums\PaymentStatus;

/**
 * نتیجهٔ عملیات پرداخت — تغییرناپذیر.
 *
 * وضعیت، مرجع دروازه (gatewayRef) و پیام. isSuccess در برابر Success/Verified درست است.
 */
final readonly class PaymentResult
{
    public function __construct(
        public PaymentStatus $status,
        public string $gatewayRef = '',
        public string $message = '',
    ) {
    }

    public function isSuccess(): bool
    {
        return $this->status === PaymentStatus::Success
            || $this->status === PaymentStatus::Verified;
    }
}
