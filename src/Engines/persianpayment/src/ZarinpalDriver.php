<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

/** درایور زرین‌پال (شبیه‌سازی بدون فراخوانی واقعی API). */
final class ZarinpalDriver implements PaymentDriverContract
{
    public function name(): string
    {
        return 'zarinpal';
    }

    public function request(int $amountRials, string $callbackUrl, string $description = ''): array
    {
        return [
            'transaction_id' => 'zp-' . $amountRials . '-' . bin2hex(random_bytes(3)),
            'redirect_url' => 'https://zarinpal.com/pg/StartPay/' . $amountRials,
        ];
    }

    public function verify(string $transactionId): bool
    {
        return str_starts_with($transactionId, 'zp-');
    }
}
