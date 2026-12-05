<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

/** درایور سامان (شبیه‌سازی). */
final class SamanDriver implements PaymentDriverContract
{
    public function name(): string
    {
        return 'saman';
    }

    public function request(int $amountRials, string $callbackUrl, string $description = ''): array
    {
        return [
            'transaction_id' => 'sm-' . $amountRials,
            'redirect_url' => 'https://sep.shapal.ir/pg/' . $amountRials,
        ];
    }

    public function verify(string $transactionId): bool
    {
        return str_starts_with($transactionId, 'sm-');
    }
}
