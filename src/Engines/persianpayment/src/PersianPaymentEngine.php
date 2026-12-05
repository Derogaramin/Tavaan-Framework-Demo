<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\InfrastructureException;

/**
 * موتور ۸۱ — Persian Payment: پرداخت فارسی با درایورهای قابل‌تعویض (زرین‌پال/سامان).
 * phase 840، layer 2، group persian-first، profile shared+full، survival vital، swappable true.
 */
final class PersianPaymentEngine extends AbstractEngine
{
    /** @var array<string, PaymentDriverContract> */
    private array $drivers = [];

    private ?PaymentDriverContract $default = null;

    public function __construct()
    {
        $this->registerDriver(new ZarinpalDriver());
        $this->registerDriver(new SamanDriver());
    }

    public function registerDriver(PaymentDriverContract $driver): void
    {
        $this->drivers[$driver->name()] = $driver;
        $this->default ??= $driver;
    }

    public function driver(string $name): PaymentDriverContract
    {
        if (!isset($this->drivers[$name])) {
            InfrastructureException::raise('درایور پرداخت یافت نشد — payment driver not found: ' . $name, ['driver' => $name]);
        }

        return $this->drivers[$name];
    }

    /** @return array{transaction_id:string, redirect_url:?string} */
    public function request(int $amountRials, string $callbackUrl, string $driver = 'zarinpal'): array
    {
        return $this->driver($driver)->request($amountRials, $callbackUrl);
    }

    public function verify(string $transactionId, string $driver = 'zarinpal'): bool
    {
        return $this->driver($driver)->verify($transactionId);
    }

    public function driverCount(): int
    {
        return count($this->drivers);
    }

    protected function isHealthyCheck(): bool
    {
        return $this->default !== null;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.persian-payment',
            version: '0.1.0',
            name: 'Persian Payment',
            persianName: 'پرداخت فارسی',
            contract: 'EngineContract',
            layer: 2,
            phase: 840,
            group: 'persian-first',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: true,
            minImplementations: 1,
        );
    }
}
