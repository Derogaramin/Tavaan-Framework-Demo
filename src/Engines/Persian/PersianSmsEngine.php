<?php

declare(strict_types=1);

namespace Tavaan\Engines\Persian;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\InfrastructureException;

/** قرارداد درایور پیامک ایرانی — انتزاع‌پذیر (≥۲ پیاده‌سازی). */
interface SmsDriverContract
{
    public function name(): string;

    public function send(string $to, string $message): bool;

    public function balance(): int;
}

/** درایور کاوه‌نگار (شبیه‌سازی). */
final class KavenegarDriver implements SmsDriverContract
{
    public function name(): string
    {
        return 'kavenegar';
    }

    public function send(string $to, string $message): bool
    {
        return $to !== '' && $message !== '';
    }

    public function balance(): int
    {
        return 1000;
    }
}

/** درایور فراپیامک (شبیه‌سازی). */
final class FarapayamakDriver implements SmsDriverContract
{
    public function name(): string
    {
        return 'farapayamak';
    }

    public function send(string $to, string $message): bool
    {
        return $to !== '' && $message !== '';
    }

    public function balance(): int
    {
        return 500;
    }
}

/**
 * موتور ۸۲ — Persian SMS: پیامک فارسی با درایورهای قابل‌تعویض (کاوه‌نگار/فراپیامک).
 * phase 850، layer 2، group persian-first، profile shared+full، survival non-vital، swappable true.
 */
final class PersianSmsEngine extends AbstractEngine
{
    /** @var array<string, SmsDriverContract> */
    private array $drivers = [];

    public function __construct()
    {
        $this->registerDriver(new KavenegarDriver());
        $this->registerDriver(new FarapayamakDriver());
    }

    public function registerDriver(SmsDriverContract $driver): void
    {
        $this->drivers[$driver->name()] = $driver;
    }

    public function driver(string $name): SmsDriverContract
    {
        if (!isset($this->drivers[$name])) {
            InfrastructureException::raise('درایور پیامک یافت نشد — sms driver not found: ' . $name, ['driver' => $name]);
        }

        return $this->drivers[$name];
    }

    public function send(string $to, string $message, string $driver = 'kavenegar'): bool
    {
        return $this->driver($driver)->send($to, $message);
    }

    public function balance(string $driver = 'kavenegar'): int
    {
        return $this->driver($driver)->balance();
    }

    public function driverCount(): int
    {
        return count($this->drivers);
    }

    protected function isHealthyCheck(): bool
    {
        return $this->drivers !== [];
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.persian-sms',
            version: '0.1.0',
            name: 'Persian SMS',
            persianName: 'پیامک فارسی',
            contract: 'EngineContract',
            layer: 2,
            phase: 850,
            group: 'persian-first',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: true,
            minImplementations: 1,
        );
    }
}
