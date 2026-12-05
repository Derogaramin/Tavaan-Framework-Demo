<?php

declare(strict_types=1);

namespace Tavaan\Engines\ServerPort;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۷۴ — Server Port: انتزاع بر پورت/میزبان سرور توسعه (php -S).
 * phase 730، layer 2، group server، profile shared+full، survival vital.
 */
final class ServerPortEngine extends AbstractEngine
{
    public function __construct(
        private readonly string $host = '127.0.0.1',
        private readonly int $port = 8000,
    ) {
    }

    public function host(): string
    {
        return $this->host;
    }

    public function port(): int
    {
        return $this->port;
    }

    /** دستور راه‌اندازی سرور توسعهٔ بومی. */
    public function listen(string $docroot): string
    {
        return sprintf('php -S %s:%d -t %s', $this->host, $this->port, $docroot);
    }

    protected function isHealthyCheck(): bool
    {
        return $this->port > 0 && $this->port < 65536;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.server-port',
            version: '0.1.0',
            name: 'Server Port',
            persianName: 'پورت سرور',
            contract: 'EngineContract',
            layer: 2,
            phase: 730,
            group: 'server',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
