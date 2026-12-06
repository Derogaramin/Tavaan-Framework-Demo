<?php

declare(strict_types=1);

namespace Tavaan\Engines\RedisCacheDriver;

/**
 * کارخانهٔ RedisCacheDriver — خواندن پیکربندی از config/defaults.php.
 *
 * host/port/timeout/auth/tls/db/persistent از پیکربندی خوانده می‌شوند و به
 * سازنده تزریق می‌گردند (auth/TLS/db را در redis() اعمال می‌کند).
 */
final class RedisCacheDriverEngineFactory
{
    /** @return array<string, mixed> */
    private static function config(): array
    {
        $path = __DIR__ . '/../config/defaults.php';

        return is_file($path) ? (array) require $path : [];
    }

    public static function create(): RedisCacheDriverEngine
    {
        $config = self::config();

        return new RedisCacheDriverEngine(
            host: (string) ($config['host'] ?? '127.0.0.1'),
            port: (int) ($config['port'] ?? 6379),
            timeout: (float) ($config['timeout'] ?? 1.0),
            auth: isset($config['auth']) && $config['auth'] !== '' ? (string) $config['auth'] : null,
            tls: isset($config['tls']) && is_array($config['tls']) ? $config['tls'] : null,
            db: (int) ($config['db'] ?? 0),
            persistent: (bool) ($config['persistent'] ?? false),
        );
    }
}
