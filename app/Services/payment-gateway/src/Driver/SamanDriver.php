<?php

declare(strict_types=1);

namespace Tavaan\Services\PaymentGateway\Driver;

use Tavaan\Services\PaymentGateway\Enums\PaymentStatus;
use Tavaan\Services\PaymentGateway\PaymentRequest;
use Tavaan\Services\PaymentGateway\PaymentResult;

/**
 * درایور سامان (بانک سامان) — پیاده‌سازی نمایشی و قطعی.
 *
 * مرجع دروازه: `sm-<orderId>`. مبلغ نامعتبر (≤۰) → Failed.
 */
final class SamanDriver implements PaymentDriver
{
    public function name(): string
    {
        return 'saman';
    }

    public function request(PaymentRequest $req): PaymentResult
    {
        if ($req->amount <= 0) {
            return new PaymentResult(PaymentStatus::Failed, '', 'مبلغ نامعتبر');
        }

        return new PaymentResult(
            PaymentStatus::Pending,
            'sm-' . $req->orderId,
            'آمادهٔ هدایت به دروازهٔ سامان',
        );
    }

    public function verify(string $gatewayRef): PaymentResult
    {
        if ($this->ownsReference($gatewayRef) && strlen($gatewayRef) > 3) {
            return new PaymentResult(PaymentStatus::Verified, $gatewayRef, 'پرداخت تأیید شد');
        }

        return new PaymentResult(PaymentStatus::Failed, $gatewayRef, 'رجوع نامعتبر');
    }

    public function ownsReference(string $gatewayRef): bool
    {
        return str_starts_with($gatewayRef, 'sm-');
    }
}
