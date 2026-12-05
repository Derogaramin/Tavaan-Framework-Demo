<?php

declare(strict_types=1);

namespace Tavaan\Services\PaymentGateway;

use Tavaan\Core\Contracts\LifecycleContract;
use Tavaan\Core\Contracts\Manifest;
use Tavaan\Core\Contracts\ServiceContract;
use Tavaan\Services\PaymentGateway\Driver\PaymentDriver;
use Tavaan\Services\PaymentGateway\Driver\SamanDriver;
use Tavaan\Services\PaymentGateway\Driver\ZarinpalDriver;
use Tavaan\Services\PaymentGateway\Enums\PaymentStatus;
use Tavaan\Services\PaymentGateway\Exceptions\PaymentGatewayException;

/**
 * سرویس دروازهٔ پرداخت — هویت پرداخت یکپارچهٔ Tavaan.
 *
 * رجیستر درایورها (زرین‌پال/سامان) + process (درخواست) + verify (تأیید).
 * تشخیص خودکار درایور از پیشوند مرجع دروازه (zp-/sm-). در فاز ۴ به OutboxEngine
 * برای رخداد payment.completed متصل می‌شود.
 */
final class PaymentGateway implements ServiceContract, PaymentGatewayContract
{
    private string $state = LifecycleContract::STATE_NEW;

    /** @var array<string, PaymentDriver> */
    private array $drivers = [];

    public function __construct(
        private string $defaultDriver = 'zarinpal',
    ) {
        $this->registerDriver(new ZarinpalDriver());
        $this->registerDriver(new SamanDriver());
    }

    public function registerDriver(PaymentDriver $driver): void
    {
        if (isset($this->drivers[$driver->name()])) {
            PaymentGatewayException::raise("درایور تکراری: {$driver->name()}", ['driver' => $driver->name()]);
        }
        $this->drivers[$driver->name()] = $driver;
    }

    public function driver(?string $name = null): PaymentDriver
    {
        $name = $name ?? $this->defaultDriver;
        if (!isset($this->drivers[$name])) {
            PaymentGatewayException::raise("درایور یافت نشد: {$name}", ['driver' => $name]);
        }

        return $this->drivers[$name];
    }

    public function process(PaymentRequest $req, ?string $driver = null): PaymentResult
    {
        return $this->driver($driver)->request($req);
    }

    public function verify(string $gatewayRef, ?string $driver = null): PaymentResult
    {
        if ($driver === null) {
            $driver = $this->detectDriver($gatewayRef);
            if ($driver === null) {
                // رجوع ناشناخته (بدون پیشوند درایور) → Failed، نه استثنا.
                return new PaymentResult(PaymentStatus::Failed, $gatewayRef, 'رجوع ناشناخته — درایور یافت نشد');
            }
        }

        return $this->driver($driver)->verify($gatewayRef);
    }

    private function detectDriver(string $gatewayRef): ?string
    {
        foreach ($this->drivers as $name => $d) {
            if ($d->ownsReference($gatewayRef)) {
                return $name;
            }
        }

        return null;
    }

    public function register(): void
    {
        $this->state = LifecycleContract::STATE_REGISTERED;
    }

    public function boot(): void
    {
        $this->state = LifecycleContract::STATE_BOOTED;
    }

    public function shutdown(): void
    {
        $this->state = LifecycleContract::STATE_SHUTDOWN;
    }

    public function state(): string
    {
        return $this->state;
    }

    public function isHealthy(): bool
    {
        return $this->state === LifecycleContract::STATE_BOOTED;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'service.payment-gateway',
            version: '0.2.0',
            name: 'PaymentGateway',
            persianName: 'دروازهٔ پرداخت',
        );
    }

    /** @return list<string> */
    public function driverNames(): array
    {
        return array_keys($this->drivers);
    }
}
