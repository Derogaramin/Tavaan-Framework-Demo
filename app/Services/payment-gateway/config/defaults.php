<?php

declare(strict_types=1);

/**
 * پیکربندی پیش‌فرض سرویس payment-gateway — درایورها، بازگشت و امنیت.
 *
 * درایورهای فارسی‌محور: zarinpal و saman (پیاده‌شده در PersianPaymentEngine).
 * merchant_id و secret باید از محیط (موتور Secret) تزریق شوند، نه در این فایل.
 */
return [
    'default_driver' => 'zarinpal',
    'drivers' => ['zarinpal', 'saman'],
    'callback_route' => '/payment/callback',
    'currency' => 'IRR',
    'security' => [
        'verify_callback_signature' => true,
        'idempotency_ttl' => 3600,
    ],
];
