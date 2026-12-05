<?php

declare(strict_types=1);

namespace Tavaan\Engines\Persian;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\InfrastructureException;

/**
 * قرارداد درایور پرداخت ایرانی — انتزاع‌پذیر (≥۲ پیاده‌سازی).
 */
interface PaymentDriverContract
{
    public function name(): string;

    /** @return array{transaction_id:string, redirect_url:?string} */
    public function request(int $amountRials, string $callbackUrl, string $description = ''): array;

    public function verify(string $transactionId): bool;
}

/** درایور زرین‌پال (شبیه‌سازی بدون فراخوانی واقعی API). */
final class ZarinpalDriver implements PaymentDriverContract
{
    public function name(): string
    {
        return 'zarinpal';
    }

    public function request(int $amountRials, string $callbackUrl, string $description = ''): array
    {
        return [
            'transaction_id' => 'zp-' . $amountRials . '-' . bin2hex(random_bytes(3)),
            'redirect_url' => 'https://zarinpal.com/pg/StartPay/' . $amountRials,
        ];
    }

    public function verify(string $transactionId): bool
    {
        return str_starts_with($transactionId, 'zp-');
    }
}

/** درایور سامان (شبیه‌سازی). */
final class SamanDriver implements PaymentDriverContract
{
    public function name(): string
    {
        return 'saman';
    }

    public function request(int $amountRials, string $callbackUrl, string $description = ''): array
    {
        return [
            'transaction_id' => 'sm-' . $amountRials,
            'redirect_url' => 'https://sep.shapal.ir/pg/' . $amountRials,
        ];
    }

    public function verify(string $transactionId): bool
    {
        return str_starts_with($transactionId, 'sm-');
    }
}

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
