<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

/**
 * قرارداد درایور پرداخت ایرانی — انتزاع‌پذیر (≥۲ پیاده‌سازی).
 */
interface PaymentDriverContract
{
    public function name(): string;

    /** @return array{transaction_id:string, redirect_url:?string} */
    public function request(int $amountRials, string $callbackUrl, string $description = ''): array;

    public function verify(string $transactionId): bool;
}
