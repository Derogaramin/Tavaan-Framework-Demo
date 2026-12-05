<?php

declare(strict_types=1);

namespace Tavaan\Engines\Persian;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\InfrastructureException;

/** قرارداد درایور پست ایرانی — انتزاع‌پذیر. */
interface PostDriverContract
{
    public function name(): string;

    /** @return array{status:string, delivered:bool} */
    public function track(string $trackingCode): array;
}

/** درایور پست ایران (شبیه‌سازی). */
final class IranPostDriver implements PostDriverContract
{
    public function name(): string
    {
        return 'iran-post';
    }

    public function track(string $trackingCode): array
    {
        if ($trackingCode === '') {
            InfrastructureException::raise('کد رهگیری خالی است — empty tracking code', []);
        }

        return ['status' => 'در حال ارسال', 'delivered' => false];
    }
}

/**
 * موتور ۸۳ — Persian Post: پست فارسی با درایور قابل‌تعویض (پست ایران).
 * phase 860، layer 2، group persian-first، profile shared+full، survival non-vital، swappable true.
 */
final class PersianPostEngine extends AbstractEngine
{
    /** @var array<string, PostDriverContract> */
    private array $drivers = [];

    public function __construct()
    {
        $this->registerDriver(new IranPostDriver());
    }

    public function registerDriver(PostDriverContract $driver): void
    {
        $this->drivers[$driver->name()] = $driver;
    }

    public function driver(string $name): PostDriverContract
    {
        if (!isset($this->drivers[$name])) {
            InfrastructureException::raise('درایور پست یافت نشد — post driver not found: ' . $name, ['driver' => $name]);
        }

        return $this->drivers[$name];
    }

    /** @return array{status:string, delivered:bool} */
    public function track(string $trackingCode, string $driver = 'iran-post'): array
    {
        return $this->driver($driver)->track($trackingCode);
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
            id: 'engine.persian-post',
            version: '0.1.0',
            name: 'Persian Post',
            persianName: 'پست فارسی',
            contract: 'EngineContract',
            layer: 2,
            phase: 860,
            group: 'persian-first',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: true,
            minImplementations: 1,
        );
    }
}
