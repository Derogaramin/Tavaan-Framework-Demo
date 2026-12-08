<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPost;

use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\Secret\SecretEngine;

/**
 * کارخانهٔ موتور پست فارسی — HttpClient+Secret+driverConfig تزریق.
 */
final class PersianPostEngineFactory
{
    /**
     * @param array<string, array{name:string, base_url:string, token:string}> $driverConfig
     */
    public static function create(
        HttpTransport $http,
        SecretEngine $secret,
        array $driverConfig,
    ): PersianPostEngine {
        unset($secret); // SecretEngine اعتبارِ رازها در caller؛ درایورها از PostConfig تغذیه می‌کنند.

        return new PersianPostEngine($http, new SecretEngine(), $driverConfig);
    }
}
