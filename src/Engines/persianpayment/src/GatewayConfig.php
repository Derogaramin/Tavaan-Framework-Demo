<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

/**
 * پیکربندی یک دروازهٔ پرداخت — merchantId/secret از SecretEngine، sandbox flag،
 * callbackUrl از پیکربندی. هیچ راز پیش‌فرضی نداریم.
 */
final readonly class GatewayConfig
{
    public function __construct(
        public string $name,
        public string $merchantId,
        public string $secret,
        public string $callbackUrl,
        public bool $sandbox = false,
    ) {
    }

    /** نشانی پایهٔ API بسته بهٔ sandbox. */
    public function baseUrl(): string
    {
        return $this->sandbox ? 'https://sandbox.zarinpal.com' : 'https://api.zarinpal.com';
    }
}
