<?php

declare(strict_types=1);

namespace Tavaan\Services\PaymentGateway;

/**
 * کارخانهٔ سرویس دروازهٔ پرداخت.
 */
final class PaymentGatewayFactory
{
    public static function create(): PaymentGateway
    {
        return new PaymentGateway();
    }

    public static function createWithDefault(string $defaultDriver): PaymentGateway
    {
        return new PaymentGateway($defaultDriver);
    }
}
