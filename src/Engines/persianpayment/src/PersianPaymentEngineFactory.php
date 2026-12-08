<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\HttpClient\HttpTransport;

/**
 * کارخانهٔ موتور پرداخت فارسی — HttpClient+Clock+Hashing+driverConfigs تزریق.
 * driverConfigs: کلید درایور → {name, merchant_id, secret, callback_url, sandbox?}.
 *
 * M-vestigial-Secret (دور ۲): SecretEngine حذف شد — درایورها از GatewayConfig
 * (driverConfigs) تغذیه می‌کنند که رازها در سطح پشته از SecretEngine می‌گیرند.
 */
final class PersianPaymentEngineFactory
{
    /**
     * @param array<string, array{name:string, merchant_id:string, secret:string, callback_url:string, sandbox?:bool}> $driverConfigs
     * @param list<string> $callbackAllowlist
     */
    public static function create(
        HttpTransport $http,
        ClockEngine $clock,
        HashingEngine $hash,
        array $driverConfigs,
        array $callbackAllowlist = ['app.test', 'localhost', 'tavaan.local'],
    ): PersianPaymentEngine {
        return new PersianPaymentEngine($http, $clock, $hash, $driverConfigs, $callbackAllowlist);
    }
}
