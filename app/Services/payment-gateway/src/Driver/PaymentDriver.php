<?php

declare(strict_types=1);

namespace Tavaan\Services\PaymentGateway\Driver;

use Tavaan\Services\PaymentGateway\PaymentRequest;
use Tavaan\Services\PaymentGateway\PaymentResult;

/**
 * قرارداد درایور دروازهٔ پرداخت — هر درایور (زرین‌پال/سامان/...) این را پیاده می‌کند.
 *
 * در نسخهٔ تولید، پیاده‌سازی واقعی با فراخوانی HTTP به دروازه انجام می‌شود؛
 * پیاده‌سازی نمایشی درون‌حافظه‌ای و قطعی برای demo است.
 */
interface PaymentDriver
{
    /** نام یکتای درایور (zarinpal/saman). */
    public function name(): string;

    /** ساخت درخواست پرداخت و بازگرداندن مرجع دروازه. */
    public function request(PaymentRequest $req): PaymentResult;

    /** تأیید پرداخت با مرجع دروازه. */
    public function verify(string $gatewayRef): PaymentResult;

    /** آیا این مرجع متعلق به این درایور است؟ (برای تشخیص خودکار در verify) */
    public function ownsReference(string $gatewayRef): bool;
}
