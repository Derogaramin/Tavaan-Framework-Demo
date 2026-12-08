<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

/**
 * قرارداد درایور پرداخت ایرانی — انتزاع‌پذیر (≥۲ پیاده‌سازی).
 *
 * SECURE (گروه ۸): verify() اکنون signature واقعی دارد — expectedAmount +
 * callbackParams خام. درایور باید (۱) دروازه را با HttpClient فراخوانی کند،
 * (۲) مبلغ بازگشتی را با expectedAmount مقایسه کند، (۳) امضای HMAC را در صورت
 * وجود اعتبارسنجی کند. callback جعلی (Authority نامعتبر / بدون امضا) رد می‌شود.
 */
interface PaymentDriverContract
{
    public function name(): string;

    /**
     * درخواست پرداخت — redirect_url از توکن/Authority دروازه است (نه از amount).
     *
     * @return array{transaction_id:string, redirect_url:?string}
     */
    public function request(int $amountRials, string $callbackUrl, string $description = ''): array;

    /**
     * تأیید واقعی — فراخوانی API دروازه + مقایسهٔ مبلغ + اعتبارسنجی امضا.
     *
     * @param array<string, mixed> $callbackParams پارامترهای خام callback (query/body).
     * @throws \Tavaan\Engines\PersianPayment\Exceptions\PersianPaymentEngineException هنگام شکست تأیید.
     */
    public function verify(string $transactionId, int $expectedAmountRials, array $callbackParams): PaymentReceipt;
}
