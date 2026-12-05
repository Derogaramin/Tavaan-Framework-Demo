<?php

declare(strict_types=1);

namespace Tavaan\Engines\HttpClient;

final class HttpClientEngineFactory
{
    public static function create(): HttpClientEngine
    {
        return new HttpClientEngine();
    }
}
