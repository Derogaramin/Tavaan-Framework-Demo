<?php

declare(strict_types=1);

namespace Tavaan\Engines\HttpClient;

final class HttpClientEngineFactory
{
    /** @return array<string, mixed> */
    private static function config(): array
    {
        $path = __DIR__ . '/../config/defaults.php';

        return is_file($path) ? (array) require $path : [];
    }

    public static function create(): HttpClientEngine
    {
        $config = self::config();

        return new HttpClientEngine(
            allowLoopback: (bool) ($config['allow_loopback'] ?? false),
            caInfo: isset($config['ca_info']) && is_string($config['ca_info']) ? $config['ca_info'] : null,
            connectTimeout: (int) ($config['connect_timeout'] ?? 5),
            timeout: (int) ($config['timeout'] ?? 15),
            maxRedirects: (int) ($config['max_redirects'] ?? 5),
        );
    }
}
