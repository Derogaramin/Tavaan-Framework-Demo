<?php

declare(strict_types=1);

namespace Tavaan\Engines\IntegrationWebhook;

use Tavaan\Engines\IntegrationWebhook\Exceptions\IntegrationWebhookEngineException;

/**
 * شیء مقدار نشانی وب‌هوک اعتبارسنجی‌شده — تغییرناپذیر.
 *
 * نشانی خروجی را اعتبارسنجی می‌کند: فقط https مجاز است (مگر allow_http=true در
 * Config) و میزبان باید در allowlist (webhook.allowlist) باشد اگر فهرست غیرخالی
 * تنظیم شده باشد. رد طرح/میزبان نامعتبر = IntegrationWebhookEngineException.
 */
final readonly class WebhookUrl
{
    public function __construct(
        public string $url,
        public bool $https,
        public string $host,
    ) {
    }

    /**
     * @param list<string> $allowlist
     * @param array<string, mixed> $config
     */
    public static function validate(string $url, array $allowlist = [], array $config = []): self
    {
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host']) || $parts['host'] === '') {
            IntegrationWebhookEngineException::raise('نشانی وب‌هوک نامعتبر — invalid webhook url', ['url' => self::redact($url)]);
        }
        $scheme = strtolower((string) $parts['scheme']);
        $host = (string) $parts['host'];
        $allowHttp = (bool) ($config['webhook.allow_http'] ?? false);
        if ($scheme !== 'https' && !($scheme === 'http' && $allowHttp)) {
            IntegrationWebhookEngineException::raise('فقط https مجاز است — https-only webhook url', ['scheme' => $scheme]);
        }
        if ($allowlist !== [] && !in_array($host, $allowlist, true)) {
            IntegrationWebhookEngineException::raise('میزبان خارج allowlist — host not allowlisted: ' . $host, ['host' => $host]);
        }

        return new self($url, $scheme === 'https', $host);
    }

    private static function redact(string $url): string
    {
        $parts = parse_url($url);

        return ($parts['scheme'] ?? '') . '://' . ($parts['host'] ?? '') . '[redacted]';
    }
}
