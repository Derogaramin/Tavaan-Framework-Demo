<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\PersianSms\Exceptions\PersianSmsEngineException;
use Tavaan\Engines\PersianValidation\PersianValidationEngine;
use Tavaan\Engines\RateLimit\RateLimitEngine;
use Tavaan\Exception\Access\RateLimit;
use Tavaan\Exception\InfrastructureException;

/**
 * موتور ۸۲ — Persian SMS: پیامک فارسی با درایورهای قابل‌تعویض (کاوه‌نگار/فراپیامک).
 *
 * SECURE (گروه ۸، S4 HIGH):
 *  - RateLimitEngine تزریق می‌شود؛ `send()` پیش از ارسال سطل گیرنده (۳/۱۰دقیقه) و
 *    سطل قالب را اعمال می‌کند — تلاش چهارم به همان گیرنده در پنجره → SmsResult
 *    throttled (یا RateLimit استثنا در `enforce`).
 *  - `$to` پیش از ارسال با PersianValidation.mobile() تأیید می‌شود — «۱۲۳» رد می‌شود.
 *  - SmsMessage رمزنگاری (GSM-7/UCS-2) و تعداد بخش را محاسبه می‌کند — پیام فارسی
 *    ۷۵ نویسه‌ای → segments===2.
 *
 * HIGH: `verifyCode(to, template, params, driver)` الگوی OTP کاوه‌نگار (lookup.json).
 * `sendBulk(recipients, message, driver)` ارسال گروهی. `balance()` فراخوانی واقعی API.
 * هیچ apiKey پیش‌فرضی — همه از ProviderConfig (driverConfigs).
 *
 * M-PersianSms-phantom (دور ۲): PersianValidationEngine اکنون از طریق ctor تزریق
 * می‌شود (نه نمونه‌سازی در هر فراخوانی assertMobile) — رفع anti-pattern مشابه
 * PersianAddress (گروه ۸ دور ۱). dependsOn شامل engine.persian-validation.
 *
 * phase 850، layer 2، group persian-first، profile shared+full، survival non-vital، swappable true.
 */
final class PersianSmsEngine extends AbstractEngine
{
    private const RATE_LIMIT_PER_RECIPIENT = 3;
    private const RATE_LIMIT_WINDOW = 600;
    private const RATE_LIMIT_PER_TEMPLATE = 5;

    /** @var array<string, SmsDriverContract> */
    private array $drivers = [];

    public function __construct(
        private readonly HttpTransport $http,
        private readonly RateLimitEngine $rateLimit,
        private readonly PersianValidationEngine $validation,
        array $driverConfigs,
    ) {
        // M-vestigial-Secret (دور ۲): SecretEngine حذف شد — درایورها از ProviderConfig
        // (driverConfigs) تغذیه می‌کنند که رازها در سطح پشته از SecretEngine می‌گیرند.
        $this->buildDrivers($driverConfigs);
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

    public function send(string $to, string $message, string $driver = 'kavenegar'): SmsResult
    {
        $this->assertMobile($to);
        $this->enforceRecipientLimit($to);
        $msg = new SmsMessage($to, $message);
        if ($msg->segments <= 0) {
            PersianSmsEngineException::raise(
                'پیام خالی — empty message body',
                ['to' => $to],
            );
        }

        return $this->driver($driver)->send($msg);
    }

    /**
     * ارسال OTP — کاربرد اصلی پیامک ایرانی. $params: کلید→مقدار (token، token2، …).
     */
    public function verifyCode(string $to, string $template, array $params, string $driver = 'kavenegar'): SmsResult
    {
        $this->assertMobile($to);
        $this->enforceRecipientLimit($to);
        $this->enforceTemplateLimit($to, $template);

        return $this->driver($driver)->verifyCode($to, new SmsTemplate($template, $params));
    }

    /**
     * @param list<string> $recipients
     * @return array<string, SmsResult>
     */
    public function sendBulk(array $recipients, string $message, string $driver = 'kavenegar'): array
    {
        $results = [];
        foreach ($recipients as $to) {
            try {
                $results[$to] = $this->send($to, $message, $driver);
            } catch (RateLimit $e) {
                $results[$to] = new SmsResult(SmsResult::STATUS_THROTTLED, null, 0, 0);
            }
        }

        return $results;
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
            dependsOn: ['engine.http-client', 'engine.rate-limit', 'engine.persian-validation'],
            swappable: true,
            minImplementations: 1,
        );
    }

    // ==== اعتبارسنجی + محدودیت نرخ ====

    private function assertMobile(string $to): void
    {
        // M-PersianSms-phantom (دور ۲): از validation تزریق‌شده استفاده می‌شود (نه new per-call).
        if (!$this->validation->mobile($to)) {
            PersianSmsEngineException::raise(
                'گیرنده نامعتبر — invalid mobile: ' . $to,
                ['to' => $to],
            );
        }
    }

    private function enforceRecipientLimit(string $to): void
    {
        $result = $this->rateLimit->attempt('sms:recipient:' . $to, self::RATE_LIMIT_PER_RECIPIENT, self::RATE_LIMIT_WINDOW);
        if (!$result['allowed']) {
            throw new RateLimit(
                'سقف پیامک به گیرنده — sms recipient rate limit exceeded: ' . $to,
                ['to' => $to, 'retryAfter' => $result['retryAfter']],
            );
        }
    }

    private function enforceTemplateLimit(string $to, string $template): void
    {
        $result = $this->rateLimit->attempt('sms:template:' . $template . ':' . $to, self::RATE_LIMIT_PER_TEMPLATE, self::RATE_LIMIT_WINDOW);
        if (!$result['allowed']) {
            throw new RateLimit(
                'سقف قالب پیامک — sms template rate limit exceeded: ' . $template,
                ['template' => $template, 'retryAfter' => $result['retryAfter']],
            );
        }
    }

    /**
     * @param array<string, array{name:string, api_key:string, line_number:string, sender:string, base_url?:string, password?:string}> $driverConfigs
     */
    private function buildDrivers(array $driverConfigs): void
    {
        foreach ($driverConfigs as $key => $cfg) {
            if (!is_array($cfg) || !isset($cfg['name'], $cfg['api_key'], $cfg['line_number'], $cfg['sender'])) {
                continue;
            }
            $config = new ProviderConfig(
                name: (string) $cfg['name'],
                apiKey: (string) $cfg['api_key'],
                lineNumber: (string) $cfg['line_number'],
                sender: (string) $cfg['sender'],
                baseUrl: (string) ($cfg['base_url'] ?? 'https://api.kavenegar.com/v1'),
                password: isset($cfg['password']) ? (string) $cfg['password'] : null,
            );
            $driver = match ($key) {
                'kavenegar' => new KavenegarDriver($this->http, $config),
                'farapayamak' => new FarapayamakDriver($this->http, $config),
                default => null,
            };
            if ($driver !== null) {
                $this->registerDriver($driver);
            }
        }
    }
}
