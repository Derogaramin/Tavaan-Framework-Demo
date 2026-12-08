<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\PersianPayment\Exceptions\PersianPaymentEngineException;
use Tavaan\Exception\InfrastructureException;

/**
 * موتور ۸۱ — Persian Payment: پرداخت فارسی با درایورهای قابل‌تعویض (زرین‌پال/سامان).
 *
 * SECURE (گروه ۸، S1+S2+S3 CRITICAL/HIGH):
 *  - `request(amountRials, callbackUrl, driver)` callbackUrl را با allowlist تأیید
 *    می‌کند (no open redirect) و PaymentRequest را سمت-سرور (keyed by orderId)
 *    ذخیره می‌کند تا verify به آن متصل شود. redirect_url از توکن/Authority دروازه است.
 *  - `verify(orderId, expectedAmountRials, callbackParams, driver)` درایور را
 *    فراخوانی می‌کند؛ درایور (۱) دروازه را با HttpClient می‌زند، (۲) مبلغ بازگشتی را
 *    با expectedAmountRials مقایسه می‌کند، (۳) امضا را اعتبارسنجی می‌کند.
 *  - callback جعلی (Authority غایب / امضای ناهمخوان) → PersianPaymentEngineException.
 *  - هیچ merchantId/secret پیش‌فرضی — همه از GatewayConfig (driverConfigs).
 *
 * H1 (گروه ۸، دور ۲ — DOC-FOLLOWUP): `$transactions` یک ذخیرهٔ درون-فرآیندی است
 * (آرایهٔ سمت-سرور با کلید orderId ۱۲۸-بیت تصادفی = غیرقابل‌جعل، پس amount-binding
 * امن است). در تولید این آرایه با ری‌استارت فرآیند از بین می‌رود و `verify()` برای
 * تراکنش‌های آغازشدهٔ مشروع پس از ری‌استارت «not found» پرتاب می‌کند. تولید MUST یک
 * ذخیرهٔ پایدار (Cache/DB-backed) تزریق کند یا پشت `TransactionStoreInterface`
 * انتزاع کند (توصیه). این محدودیت در DOCS-BACKLOG (DOC-FOLLOWUP) ثبت شده است.
 *
 * phase 840، layer 2، group persian-first، profile shared+full، survival vital، swappable true.
 */
final class PersianPaymentEngine extends AbstractEngine
{
    /** @var array<string, PaymentDriverContract> */
    private array $drivers = [];

    /**
     * ذخیرهٔ درون-فرآیندی تراکنش (keyed by orderId ۱۲۸-بیت تصادفی).
     *
     * H1 INVARIANT: غیرپایدار — با ری‌استارت فرآیند از بین می‌رود. تولید MUST یک
     * ذخیرهٔ پایدار (Cache/DB-backed یا TransactionStoreInterface) جایگزین کند.
     *
     * @var array<string, PaymentRequest>
     */
    private array $transactions = [];

    /** @var list<string> میزبان‌های مجاز callback */
    private readonly array $callbackAllowlist;

    public function __construct(
        private readonly HttpTransport $http,
        private readonly ClockEngine $clock,
        private readonly HashingEngine $hash,
        array $driverConfigs,
        array $callbackAllowlist = ['app.test', 'localhost', 'tavaan.local'],
    ) {
        // M-vestigial-Secret (دور ۲): SecretEngine حذف شد — درایورها از GatewayConfig
        // (driverConfigs) تغذیه می‌کنند که رازها در سطح پشته از SecretEngine می‌گیرند.
        $this->callbackAllowlist = array_values($callbackAllowlist);
        $this->buildDrivers($driverConfigs);
    }

    public function registerDriver(PaymentDriverContract $driver): void
    {
        $this->drivers[$driver->name()] = $driver;
    }

    public function driver(string $name): PaymentDriverContract
    {
        if (!isset($this->drivers[$name])) {
            InfrastructureException::raise('درایور پرداخت یافت نشد — payment driver not found: ' . $name, ['driver' => $name]);
        }

        return $this->drivers[$name];
    }

    /**
     * درخواست پرداخت — callbackUrl با allowlist تأیید می‌شود؛ PaymentRequest
     * سمت-سرور ذخیره می‌شود تا verify به amount/orderId متصل بماند.
     *
     * @return array{transaction_id:string, redirect_url:?string, order_id:string}
     */
    public function request(int $amountRials, string $callbackUrl, string $driver = 'zarinpal'): array
    {
        $this->assertCallbackHostAllowed($callbackUrl);
        $orderId = $this->generateOrderId();
        $res = $this->driver($driver)->request($amountRials, $callbackUrl, $orderId);
        $paymentRequest = new PaymentRequest(
            amountRials: $amountRials,
            callbackUrl: $callbackUrl,
            orderId: $orderId,
            description: '',
            driver: $driver,
            transactionId: $res['transaction_id'],
            redirectUrl: $res['redirect_url'] ?? null,
        );
        $this->transactions[$orderId] = $paymentRequest;

        return ['transaction_id' => $res['transaction_id'], 'redirect_url' => $res['redirect_url'] ?? null, 'order_id' => $orderId];
    }

    /**
     * تأیید واقعی — expectedAmountRials + callbackParams خام را به درایور می‌دهد.
     * تراکنش ذخیره‌شده را می‌خواند تا transactionId و amount بسته شوند.
     */
    public function verify(string $orderId, int $expectedAmountRials, array $callbackParams, string $driver = 'zarinpal'): PaymentReceipt
    {
        $stored = $this->transactions[$orderId] ?? null;
        if (!$stored instanceof PaymentRequest) {
            PersianPaymentEngineException::raise(
                'تراکنش ذخیره‌شده یافت نشد — transaction not found (amount binding failed)',
                ['orderId' => $orderId],
            );
        }
        if ($stored->amountRials !== $expectedAmountRials) {
            PersianPaymentEngineException::raise(
                'تلاش برای تغییر مبلغ — amount tamper: stored=' . $stored->amountRials . ' expected=' . $expectedAmountRials,
                ['orderId' => $orderId, 'stored' => $stored->amountRials, 'expected' => $expectedAmountRials],
            );
        }
        if ($stored->driver !== $driver) {
            PersianPaymentEngineException::raise(
                'تلاش برای تغییر درایور — driver tamper: stored=' . $stored->driver . ' given=' . $driver,
                ['orderId' => $orderId],
            );
        }

        return $this->driver($driver)->verify($stored->transactionId, $expectedAmountRials, $callbackParams);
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
            dependsOn: ['engine.http-client', 'engine.clock', 'engine.hashing'],
            swappable: true,
            minImplementations: 1,
        );
    }

    // ==== ساخت درایورها از پیکربندی + allowlist ====

    /**
     * @param array<string, array{name:string, merchant_id:string, secret:string, callback_url:string, sandbox?:bool}> $driverConfigs
     */
    private function buildDrivers(array $driverConfigs): void
    {
        foreach ($driverConfigs as $key => $cfg) {
            if (!is_array($cfg) || !isset($cfg['name'], $cfg['merchant_id'], $cfg['secret'], $cfg['callback_url'])) {
                continue;
            }
            $config = new GatewayConfig(
                name: (string) $cfg['name'],
                merchantId: (string) $cfg['merchant_id'],
                secret: (string) $cfg['secret'],
                callbackUrl: (string) $cfg['callback_url'],
                sandbox: (bool) ($cfg['sandbox'] ?? false),
            );
            $driver = match ($key) {
                'zarinpal' => new ZarinpalDriver($this->http, $this->clock, $config),
                'saman' => new SamanDriver($this->http, $this->clock, $this->hash, $config),
                default => null,
            };
            if ($driver !== null) {
                $this->registerDriver($driver);
            }
        }
    }

    private function assertCallbackHostAllowed(string $callbackUrl): void
    {
        $host = (string) parse_url($callbackUrl, PHP_URL_HOST);
        if ($host === '' || !in_array(strtolower($host), $this->callbackAllowlist, true)) {
            PersianPaymentEngineException::raise(
                'callbackUrl با میزبان غیرمجاز — callback host not allowed: ' . $host,
                ['host' => $host, 'allowlist' => $this->callbackAllowlist],
            );
        }
        if (str_contains($callbackUrl, "\r") || str_contains($callbackUrl, "\n")) {
            PersianPaymentEngineException::raise(
                'تزریق در callbackUrl — CRLF in callback url',
                ['callbackUrl' => $callbackUrl],
            );
        }
    }

    private function generateOrderId(): string
    {
        return 'ord-' . bin2hex(random_bytes(8));
    }
}
