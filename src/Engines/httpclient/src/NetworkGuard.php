<?php

declare(strict_types=1);

namespace Tavaan\Engines\HttpClient;

use Tavaan\Exception\Infrastructure\Network;

/**
 * نگهبان SSRF — نشانی‌های خروجی را پیش از اتصال اعتبارسنجی و پین می‌کند.
 *
 * تنها طرح‌های http/https مجازند. میزبان به‌طور هم‌زمان از طریق رکوردهای
 * A (IPv4 با gethostbynamel) و AAAA (IPv6 با dns_get_record) حل می‌شود و
 * «هر» نشانی حل‌شده با filter_var + FILTER_FLAG_NO_PRIV_RANGE |
 * FILTER_FLAG_NO_RES_RANGE اعتبارسنجی می‌گردد — این کار لوکال
 * (127/8، ::1)، خصوصی (10/8، 172.16/12، 192.168/16، fc00::/7)،
 * link-local (169.254/16 — متادیتای ابری)، reserved و 0.0.0.0 را رد
 * می‌کند. فهرست نشانی‌های اعتبارسنجی‌شده برای CURLOPT_RESOLVE برگردانده
 * می‌شود تا curl به میزبان اصلی وصل «نشود» و فقط از نشانی‌های امن استفاده
 * کند — این کار هم حملهٔ DNS-rebinding (TOCTOU بین اعتبارسنجی و اتصال) و
 * هم دورزدن IPv6/AAAA را می‌بندد.
 *
 * وقتی allowLoopback فعال باشد (برای آزمون با سرور محلی)، حل/اعتبارسنجی
 * میزبان نادیده گرفته می‌شود و فهرست نشانی‌ها خالی برمی‌گردد — پیش‌فرض
 * خاموش (امن برای تولید).
 *
 * همهٔ فراخوانی‌های Network::raise نشانی را از نظر user:pass@ و رشتهٔ
 * پرسش redact می‌کنند تا اعتبار/توکن‌ها در استثنا نشت نکنند (MED-1).
 */
final readonly class NetworkGuard
{
    public function __construct(private bool $allowLoopback = false)
    {
    }

    /**
     * اعتبارسنجی نشانی و بازگرداندن ابردادهٔ پین‌شده.
     *
     * @return array{host:string, port:?int, scheme:string, ips:list<string>}
     */
    public function validateUrl(string $url): array
    {
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host']) || $parts['host'] === '') {
            Network::raise('نشانی نامعتبر — invalid URL: ' . self::redactUrl($url), self::redactedContext($url));
        }
        $scheme = strtolower((string) $parts['scheme']);
        if ($scheme !== 'http' && $scheme !== 'https') {
            Network::raise('طرح غیرمجاز — scheme not allowed: ' . $scheme, self::redactedContext($url, ['scheme' => $scheme]));
        }
        $host = (string) $parts['host'];
        $port = isset($parts['port']) ? (int) $parts['port'] : null;
        $ips = $this->allowLoopback ? [] : $this->resolveAndValidateHost($host, $url);

        return ['host' => $host, 'port' => $port, 'scheme' => $scheme, 'ips' => $ips];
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

    /**
     * میزبان را به‌طور هم‌زمان از طریق A و AAAA حل و «هر» نشانی را اعتبارسنجی
     * می‌کند. fail-closed: اگر نشانی نامحلول باشد یا حتی یک نشانی ناامن باشد
     * استثنا می‌دهد.
     *
     * @return list<string> نشانی‌های اعتبارسنجی‌شده (IPv4 + IPv6)
     */
    public function resolveAndValidateHost(string $host, string $url): array
    {
        if ($host === '') {
            Network::raise('میزبان نامعتبر/نامحلول — host unresolved: ' . $host, self::redactedContext($url, ['host' => $host]));
        }

        $ips = [];
        if (filter_var($host, \FILTER_VALIDATE_IP) !== false) {
            // نشانی مستقیم — بدون حل DNS.
            $ips[] = $host;
        } else {
            // رکوردهای A (IPv4) — gethostbynamel.
            $aRecords = gethostbynamel($host);
            if (is_array($aRecords)) {
                foreach ($aRecords as $ip) {
                    $ips[] = (string) $ip;
                }
            }
            // رکوردهای AAAA (IPv6) — dns_get_record. این کار حل مجدد و
            // ترجیح IPv6 توسط curl/Happy-Eyeballs را پین‌شده خنثی می‌کند.
            $aaaaRecords = @dns_get_record($host, \DNS_AAAA);
            if (is_array($aaaaRecords)) {
                foreach ($aaaaRecords as $rec) {
                    if (isset($rec['ipv6']) && is_string($rec['ipv6']) && $rec['ipv6'] !== '') {
                        $ips[] = $rec['ipv6'];
                    }
                }
            }
        }

        $ips = array_values(array_unique($ips));
        if ($ips === []) {
            Network::raise('میزبان نامعتبر/نامحلول — host unresolved: ' . $host, self::redactedContext($url, ['host' => $host]));
        }

        foreach ($ips as $ip) {
            if (filter_var($ip, \FILTER_VALIDATE_IP, \FILTER_FLAG_NO_PRIV_RANGE | \FILTER_FLAG_NO_RES_RANGE) === false) {
                Network::raise('میزبان غیرامن (لوکال/خصوصی/لینک‌محلی) — unsafe host: ' . $host . ' → ' . $ip, self::redactedContext($url, ['host' => $host, 'ip' => $ip]));
            }
        }

        return $ips;
    }

    /**
     * ساخت خطوط CURLOPT_RESOLVE برای پین کردن میزبان به نشانی‌های
     * اعتبارسنجی‌شده. اگر port داده شود فقط همان port پین می‌شود؛ در غیر
     * این صورت هم ۸۰ و هم ۴۴۳.
     *
     * @param list<string> $ips
     *
     * @return list<string>
     */
    public function buildResolveLines(string $host, array $ips, ?int $port = null): array
    {
        if ($ips === []) {
            return [];
        }
        $ports = $port !== null ? [$port] : [80, 443];
        $lines = [];
        foreach ($ips as $ip) {
            foreach ($ports as $p) {
                $lines[] = $host . ':' . $p . ':' . $ip;
            }
        }

        return $lines;
    }

    /**
     * نشانی را از نظر user:pass@، رشتهٔ پرسش و fragment redact می‌کند —
     * فقط scheme://host[:port]/path باقی می‌ماند و در صورت وجود بخش‌های
     * حساس «[redacted]» به انتهای آن افزوده می‌شود.
     */
    public static function redactUrl(string $url): string
    {
        $parts = parse_url($url);
        if ($parts === false) {
            return '[unparseable url]';
        }
        $scheme = isset($parts['scheme']) ? $parts['scheme'] . '://' : '';
        $host = $parts['host'] ?? '';
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $path = $parts['path'] ?? '';
        $rebuilt = $scheme . $host . $port . $path;
        $hadSensitive = isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment']);

        return $hadSensitive ? $rebuilt . '[redacted]' : $rebuilt;
    }

    /**
     * زمینهٔ استثنا با نشانیٔ redact‌شده.
     *
     * @param array<string, mixed> $extra
     *
     * @return array<string, mixed>
     */
    public static function redactedContext(string $url, array $extra = []): array
    {
        return array_merge(['url' => self::redactUrl($url)], $extra);
    }
}
