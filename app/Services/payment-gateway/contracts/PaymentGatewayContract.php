<?php

declare(strict_types=1);

namespace Tavaan\Services\PaymentGateway;

use Tavaan\Services\PaymentGateway\Driver\PaymentDriver;

/**
 * قرارداد اختصاصی سرویس دروازهٔ پرداخت — پرداخت یکپارچه با درایور چندگانه.
 */
interface PaymentGatewayContract
{
    public function registerDriver(PaymentDriver $driver): void;

    public function driver(?string $name = null): PaymentDriver;

    /** درخواست پرداخت و بازگرداندن مرجع دروازه. */
    public function process(PaymentRequest $req, ?string $driver = null): PaymentResult;

    /** تأیید پرداخت با مرجع دروازه (تشخیص خودکار درایور در صورت نامگذاری نشدن). */
    public function verify(string $gatewayRef, ?string $driver = null): PaymentResult;
}
