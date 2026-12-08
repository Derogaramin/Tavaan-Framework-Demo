<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms;

use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\PersianValidation\PersianValidationEngine;
use Tavaan\Engines\RateLimit\RateLimitEngine;

/**
 * کارخانهٔ موتور پیامک فارسی — HttpClient+RateLimit+PersianValidation+driverConfigs تزریق.
 *
 * M-PersianSms-phantom (دور ۲): PersianValidationEngine تزریق می‌شود (رفع new per-call).
 * M-vestigial-Secret (دور ۲): SecretEngine حذف شد — درایورها از ProviderConfig تغذیه می‌کنند.
 */
final class PersianSmsEngineFactory
{
    /**
     * @param array<string, array{name:string, api_key:string, line_number:string, sender:string, base_url?:string, password?:string}> $driverConfigs
     */
    public static function create(
        HttpTransport $http,
        RateLimitEngine $rateLimit,
        PersianValidationEngine $validation,
        array $driverConfigs,
    ): PersianSmsEngine {
        return new PersianSmsEngine($http, $rateLimit, $validation, $driverConfigs);
    }
}
