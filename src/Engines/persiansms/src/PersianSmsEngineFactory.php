<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms;

use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\RateLimit\RateLimitEngine;
use Tavaan\Engines\Secret\SecretEngine;

/**
 * کارخانهٔ موتور پیامک فارسی — HttpClient+RateLimit+Secret+driverConfigs تزریق.
 */
final class PersianSmsEngineFactory
{
    /**
     * @param array<string, array{name:string, api_key:string, line_number:string, sender:string, base_url?:string}> $driverConfigs
     */
    public static function create(
        HttpTransport $http,
        RateLimitEngine $rateLimit,
        SecretEngine $secret,
        array $driverConfigs,
    ): PersianSmsEngine {
        unset($secret); // SecretEngine اعتبارِ رازها در caller؛ درایورها از ProviderConfig تغذیه می‌کنند.

        return new PersianSmsEngine($http, $rateLimit, new SecretEngine(), $driverConfigs);
    }
}
