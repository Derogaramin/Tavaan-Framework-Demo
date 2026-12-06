<?php

declare(strict_types=1);

namespace Tavaan\Engines\HttpClient;

use Tavaan\Exception\Infrastructure\Network;

/**
 * نگهبان SSRF — نشانی‌های خروجی را پیش از اتصال اعتبارسنجی می‌کند.
 *
 * تنها طرح‌های http/https مجازند؛ میزبان‌های لوکال/خصوصی/لینک‌محلی
 * (شامل متادیتای ابری 169.254.169.254) و نشانی‌های نامعتبر رد می‌شوند.
 * وقتی allowLoopback فعال باشد (برای آزمون با سرور محلی)، بررسی
 * میزبان نادیده گرفته می‌شود — پیش‌فرض خاموش (امن برای تولید).
 */
final readonly class NetworkGuard
{
    public function __construct(private bool $allowLoopback = false)
    {
    }

    /** اعتبارسنجی نشانی؛ نقض = Network. */
    public function validateUrl(string $url): void
    {
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host']) || $parts['host'] === '') {
            Network::raise('نشانی نامعتبر — invalid URL: ' . $url, ['url' => $url]);
        }
        $scheme = strtolower((string) $parts['scheme']);
        if ($scheme !== 'http' && $scheme !== 'https') {
            Network::raise('طرح غیرمجاز — scheme not allowed: ' . $scheme, ['url' => $url, 'scheme' => $scheme]);
        }
        if (!$this->allowLoopback) {
            $this->assertSafeHost((string) $parts['host'], $url);
        }
    }

    /** حل مسیر نسبی Location نسبت به نشانی پایه. */
    public function resolveRedirect(string $base, string $location): string
    {
        if (parse_url($location, \PHP_URL_SCHEME) !== null) {
            return $location;
        }
        $baseParts = parse_url($base);
        $scheme = $baseParts['scheme'] ?? 'https';
        $host = $baseParts['host'] ?? '';
        $port = isset($baseParts['port']) ? ':' . $baseParts['port'] : '';
        if (str_starts_with($location, '/')) {
            return $scheme . '://' . $host . $port . $location;
        }
        $path = rtrim((string) ($baseParts['path'] ?? ''), '/');

        return $scheme . '://' . $host . $port . $path . '/' . $location;
    }

    private function assertSafeHost(string $host, string $url): void
    {
        $ips = filter_var($host, \FILTER_VALIDATE_IP) ? [$host] : gethostbynamel($host);
        if ($ips === false || $ips === []) {
            Network::raise('میزبان نامعتبر/نامحلول — host unresolved: ' . $host, ['url' => $url, 'host' => $host]);
        }
        foreach ($ips as $ip) {
            $valid = filter_var($ip, \FILTER_VALIDATE_IP, \FILTER_FLAG_NO_PRIV_RANGE | \FILTER_FLAG_NO_RES_RANGE);
            if ($valid === false) {
                Network::raise('میزبان غیرامن (لوکال/خصوصی/لینک‌محلی) — unsafe host: ' . $host . ' → ' . $ip, ['url' => $url, 'host' => $host, 'ip' => $ip]);
            }
        }
    }
}
