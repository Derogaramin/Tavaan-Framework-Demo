<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\Secret\SecretEngine;

/**
 * کارخانهٔ موتور پرداخت فارسی — HttpClient+Clock+Hashing+Secret+driverConfigs تزریق.
 * driverConfigs: کلید درایور → {name, merchant_id, secret, callback_url, sandbox?}.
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
        SecretEngine $secret,
        array $driverConfigs,
        array $callbackAllowlist = ['app.test', 'localhost', 'tavaan.local'],
    ): PersianPaymentEngine {
        unset($secret); // SecretEngine اعتبارِ رازها در caller انجام می‌شود؛ درایورها از GatewayConfig تغذیه می‌کنند.

        return new PersianPaymentEngine($http, $clock, $hash, new SecretEngine(), $driverConfigs, $callbackAllowlist);
    }
}
