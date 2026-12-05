<?php

declare(strict_types=1);

namespace Tavaan\Services\PaymentGateway;

final class PaymentGatewayFactory
{
    public static function create(): PaymentGateway
    {
        return new PaymentGateway();
    }
}
