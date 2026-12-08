<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPost;

use Tavaan\Engines\HttpClient\HttpTransport;

/**
 * کارخانهٔ موتور پست فارسی — HttpClient+driverConfig تزریق.
 *
 * M-vestigial-Secret (دور ۲): SecretEngine حذف شد — درایور از PostConfig تغذیه می‌کند.
 */
final class PersianPostEngineFactory
{
    /**
     * @param array<string, array{name:string, base_url:string, token:string}> $driverConfig
     */
    public static function create(
        HttpTransport $http,
        array $driverConfig,
    ): PersianPostEngine {
        return new PersianPostEngine($http, $driverConfig);
    }
}
