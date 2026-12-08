<?php

declare(strict_types=1);

namespace Tavaan\Engines\IntegrationWebhook;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\IntegrationWebhook\Exceptions\IntegrationWebhookEngineException;
use Tavaan\Engines\Secret\SecretEngine;

/**
 * موتور ۱۲۳ — Integration & Webhook: امضا، راستی‌آزمایی، و ارسال امن وب‌هوک.
 *
 * CRITICAL: ارسال خروجی با HttpTransport — دفاع در عمق SSRF: لایهٔ اول WebhookUrl::validate
 * (DOC-FOLLOWUP-023 — رد private/loopback/link-local در سطح URL، حتی با allowlist) +
 * لایهٔ دوم NetworkGuard در transport (رد metadata/loopback/private در زمان اتصال)؛
 * https-only + allowlist از Config؛ سقف بدنه ۲۵۶KB. CRITICAL: ضد-replay —
 * verifySigned تلورانس ±۳۰۰s (Clock) + nonce با TTL (Cache). HIGH: راز از SecretEngine
 * (هرگز ctor string)؛ HMAC/safeCompare به HashingEngine واگذار (نه hash_hmac خام)؛
 * parse شمای GitHub/Stripe/Slack/Generic. sign/verify بدون Http هم کار می‌کنند.
 */
final class IntegrationWebhookEngine extends AbstractEngine
{
    private const TOLERANCE = 300;
    private const MAX_PAYLOAD = 262144; // 256 KB
    private const DEFAULT_KEY = 'webhook.signing_key';

    public function __construct(
        private readonly ?HttpTransport $http = null,
        private readonly ?HashingEngine $hashing = null,
        private readonly ?SecretEngine $secret = null,
        private readonly ?ClockEngine $clock = null,
        private readonly ?CacheEngine $cache = null,
        private readonly ?\Tavaan\Engines\Config $config = null,
    ) {
    }

    /** امضای HMAC-SHA256 بار با راز از SecretEngine. */
    public function sign(string $payload, ?string $secretKey = null): string
    {
        $key = $this->requireSecret($secretKey);

        return $this->hashing()->hmac($payload, $key);
    }

    /** راستی‌آزمایی با مقایسهٔ زمان-ثابت (HashingEngine::safeCompare). */
    public function verify(string $payload, string $signature, ?string $secretKey = null): bool
    {
        if (!$this->hasSecret($secretKey)) {
            return false;
        }

        return $this->hashing()->safeCompare($this->sign($payload, $secretKey), $signature);
    }

    /** ارسال خروجی با HttpTransport (SSRF-safe) + سرآیند امضا. */
    public function deliver(string $url, string $payload, array $headers = [], ?string $secretKey = null): WebhookDelivery
    {
        if ($this->http === null) {
            IntegrationWebhookEngineException::raise('HttpTransport تزریق نشده — deliver unavailable', ['url' => WebhookUrl::class]);
        }
        if (strlen($payload) > self::MAX_PAYLOAD) {
            IntegrationWebhookEngineException::raise('بدنه بیش از ۲۵۶KB — payload too large', ['size' => strlen($payload)]);
        }
        $validated = WebhookUrl::validate($url, $this->allowlist(), $this->cfg());
        $sig = $this->sign($payload, $secretKey);
        $response = $this->http->request('POST', $validated->url, $payload, $headers + ['X-Webhook-Signature' => 'sha256=' . $sig]);

        return new WebhookDelivery($validated->url, $payload, $response['status'], (string) $response['body'], $this->clock()->timestamp());
    }

    /** راستی‌آزمایی ورودی با شمای مشخص + ضد-replay. */
    public function verifySigned(string $body, array $headers, ?string $secretKey = null, WebhookScheme $scheme = WebhookScheme::Github): SignedWebhook
    {
        $key = $this->requireSecret($secretKey);

        return $this->verifier()->verify($body, $headers, $scheme, $key);
    }

    private function verifier(): WebhookVerifier
    {
        return new WebhookVerifier($this->hashing(), $this->clock(), $this->cache);
    }

    private function requireSecret(?string $secretKey): string
    {
        if ($this->secret === null) {
            IntegrationWebhookEngineException::raise('SecretEngine تزریق نشده — secret unavailable', []);
        }

        return $this->secret->required($secretKey ?? self::DEFAULT_KEY);
    }

    private function hasSecret(?string $secretKey): bool
    {
        return $this->secret !== null && $this->secret->has($secretKey ?? self::DEFAULT_KEY);
    }

    private function hashing(): HashingEngine
    {
        if ($this->hashing === null) {
            IntegrationWebhookEngineException::raise('HashingEngine تزریق نشده — hashing unavailable', []);
        }

        return $this->hashing;
    }

    private function clock(): ClockEngine
    {
        if ($this->clock === null) {
            IntegrationWebhookEngineException::raise('ClockEngine تزریق نشده — clock unavailable', []);
        }

        return $this->clock;
    }

    /** @return list<string> */
    private function allowlist(): array
    {
        $list = $this->config?->get('webhook.allowlist', []);

        return is_array($list) ? array_map('strval', $list) : [];
    }

    /** @return array<string, mixed> */
    private function cfg(): array
    {
        return ['webhook.allow_http' => (bool) ($this->config?->get('webhook.allow_http', false) ?? false)];
    }

    protected function isHealthyCheck(): bool
    {
        return $this->hasSecret(null);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.webhook',
            version: '0.1.0',
            name: 'Integration & Webhook',
            persianName: 'یکپارچه‌سازی و وب‌هوک',
            contract: 'EngineContract',
            layer: 2,
            phase: 690,
            group: 'integration',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: ['engine.http-client', 'engine.hashing', 'engine.secret', 'engine.clock'],
            swappable: false,
            minImplementations: 1,
        );
    }
}
