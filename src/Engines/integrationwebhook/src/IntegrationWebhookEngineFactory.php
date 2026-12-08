<?php

declare(strict_types=1);

namespace Tavaan\Engines\IntegrationWebhook;

use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Config;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\Secret\SecretEngine;

final class IntegrationWebhookEngineFactory
{
    public static function create(
        ?HttpTransport $http = null,
        ?HashingEngine $hashing = null,
        ?SecretEngine $secret = null,
        ?ClockEngine $clock = null,
        ?CacheEngine $cache = null,
        ?Config $config = null,
    ): IntegrationWebhookEngine {
        return new IntegrationWebhookEngine($http, $hashing, $secret, $clock, $cache, $config);
    }
}
