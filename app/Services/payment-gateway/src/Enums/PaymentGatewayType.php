<?php

declare(strict_types=1);

namespace Tavaan\Services\PaymentGateway\Enums;

/**
 * نوع درایور دروازهٔ پرداخت — نام درایورهای پشتیبانی‌شده.
 */
enum PaymentGatewayType: string
{
    case Zarinpal = 'zarinpal';
    case Saman = 'saman';

    public function persianLabel(): string
    {
        return match ($this) {
            self::Zarinpal => 'زرین‌پال',
            self::Saman => 'سامان',
        };
    }
}
