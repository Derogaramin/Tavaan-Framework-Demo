<?php

declare(strict_types=1);

namespace Tavaan\Engines\IntegrationWebhook;

use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\IntegrationWebhook\Exceptions\IntegrationWebhookEngineException;

/**
 * کمکی تجزیه/تأیید امضای ورودی وب‌هوک — تغییرناپذیر.
 *
 * مسئولیت: parse سرآیند بر اساس شمای (GitHub/Stripe/Slack/Generic)، محاسبه MAC
 * مورد انتظار (با HashingEngine)، بررسی تلورانس ±۳۰۰s (Clock)، و ضد-replay با
 * nonce در Cache. استخراج‌شده از موتور تا فایل موتور زیر سقف خط منطقی بماند.
 */
final readonly class WebhookVerifier
{
    private const TOLERANCE = 300;

    public function __construct(
        private HashingEngine $hashing,
        private ClockEngine $clock,
        private ?CacheEngine $cache = null,
    ) {
    }

    public function verify(string $body, array $headers, WebhookScheme $scheme, string $key): SignedWebhook
    {
        $sig = $this->parseSignature($headers, $scheme);
        $this->assertFresh($sig->timestamp);
        $expected = $this->computeMac($scheme, $body, $key, $sig->timestamp);
        $ok = $this->hashing->safeCompare($expected, $sig->value);
        $nonce = $this->checkReplay($body, $sig->timestamp);

        return new SignedWebhook($body, $sig, $sig->timestamp, $nonce, $ok);
    }

    private function parseSignature(array $headers, WebhookScheme $scheme): WebhookSignature
    {
        $get = static fn (string $n): ?string => $headers[$n] ?? $headers[strtolower($n)] ?? null;
        return match ($scheme) {
            WebhookScheme::Github => $this->parseGithub($get),
            WebhookScheme::Stripe => $this->parseStripe($get),
            WebhookScheme::Slack => $this->parseSlack($get),
            default => $this->parseGeneric($get),
        };
    }

    private function parseGithub(callable $get): WebhookSignature
    {
        $raw = (string) ($get('X-Hub-Signature-256') ?? '');
        if ($raw === '') {
            IntegrationWebhookEngineException::raise('سرآیند امضای GitHub مفقود — missing X-Hub-Signature-256', []);
        }

        return new WebhookSignature(WebhookScheme::Github, $this->strip($raw, 'sha256='));
    }

    private function parseStripe(callable $get): WebhookSignature
    {
        $raw = (string) ($get('Stripe-Signature') ?? '');
        if ($raw === '') {
            IntegrationWebhookEngineException::raise('سرآیند Stripe مفقود — missing Stripe-Signature', []);
        }
        [$ts, $v1] = $this->parseStripeParts($raw);
        if ($v1 === '' || $ts === null) {
            IntegrationWebhookEngineException::raise('سرآیند Stripe ناقص — malformed Stripe-Signature', []);
        }

        return new WebhookSignature(WebhookScheme::Stripe, $v1, $ts);
    }

    /** @return array{0:?int, 1:string} */
    private function parseStripeParts(string $raw): array
    {
        $ts = null;
        $v1 = '';
        foreach (explode(',', $raw) as $part) {
            $kv = explode('=', $part, 2);
            if (count($kv) !== 2) {
                continue;
            }
            if ($kv[0] === 't') {
                $ts = (int) $kv[1];
            } elseif ($kv[0] === 'v1') {
                $v1 = $kv[1];
            }
        }

        return [$ts, $v1];
    }

    private function parseSlack(callable $get): WebhookSignature
    {
        $sig = (string) ($get('X-Slack-Signature') ?? '');
        $ts = $get('X-Slack-Request-Timestamp');
        if ($sig === '' || $ts === null) {
            IntegrationWebhookEngineException::raise('سرآیند Slack مفقود — missing X-Slack-Signature/Timestamp', []);
        }

        return new WebhookSignature(WebhookScheme::Slack, $this->strip($sig, 'v0='), (int) $ts);
    }

    private function parseGeneric(callable $get): WebhookSignature
    {
        $raw = (string) ($get('X-Webhook-Signature') ?? '');

        return new WebhookSignature(WebhookScheme::Generic, $this->strip($raw, 'sha256='));
    }

    private function computeMac(WebhookScheme $scheme, string $body, string $key, ?int $ts): string
    {
        return match ($scheme) {
            WebhookScheme::Stripe => $this->hashing->hmac($ts . '.' . $body, $key),
            WebhookScheme::Slack => $this->hashing->hmac('v0:' . $ts . ':' . $body, $key),
            default => $this->hashing->hmac($body, $key),
        };
    }

    private function assertFresh(?int $timestamp): void
    {
        if ($timestamp === null) {
            return;
        }
        $diff = abs($this->clock->timestamp() - $timestamp);
        if ($diff > self::TOLERANCE) {
            IntegrationWebhookEngineException::raise('مهر زمانی تلورانس خارج — stale timestamp', ['diff' => $diff]);
        }
    }

    private function checkReplay(string $body, ?int $timestamp): ?string
    {
        if ($this->cache === null || $timestamp === null) {
            return null;
        }
        $nonce = $this->hashing->sha256($body . $timestamp);
        if ($this->cache->has($nonce)) {
            IntegrationWebhookEngineException::raise('بازپخش شناسایی شد — replay detected', ['nonce' => substr($nonce, 0, 8)]);
        }
        $this->cache->set($nonce, true, self::TOLERANCE);

        return $nonce;
    }

    private function strip(string $raw, string $prefix): string
    {
        return str_starts_with($raw, $prefix) ? substr($raw, strlen($prefix)) : $raw;
    }
}
