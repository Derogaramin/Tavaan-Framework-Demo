<?php

declare(strict_types=1);

namespace Tavaan\Engines\IntegrationWebhook;

use Tavaan\Engines\IntegrationWebhook\Exceptions\IntegrationWebhookEngineException;

/**
 * شیء مقدار نشانی وب‌هوک اعتبارسنجی‌شده — تغییرناپذیر.
 *
 * نشانی خروجی را اعتبارسنجی می‌کند: فقط https مجاز است (مگر allow_http=true در
 * Config) و میزبان باید در allowlist (webhook.allowlist) باشد اگر فهرست غیرخالی
 * تنظیم شده باشد.
 *
 * DOC-FOLLOWUP-023 — گارد SSRF لایهٔ URL: میزبان نباید به نشانی خصوصی/loopback/
 * link-local حل شود. IP literal مستقیماً چک می‌شود؛ hostname resolve می‌شود (A + AAAA)
 * و اگر حتی یکی از IPهای آن در محدودهٔ مسدود باشد، نشانی رد می‌شود. محدوده‌های مسدود:
 * RFC 1918 (10/8، 172.16/12، 192.168/16)، loopback (127/8، ::1)، link-local
 * (169.254/16 — cloud metadata، fe80::/10)، this-network (0/8)، CGNAT (100.64/10)،
 * مولتی‌کست (224/4)، محفوظ (240/4)، ULA (fc00::/7)، مولتی‌کست IPv6 (ff00::/8) و
 * نگاشت‌های IPv4-in-IPv6 (::ffff:0:0/96، 64:ff9b::/96 NAT64، ::/96 compatible) که
 * بایت‌های داخلی IPv4 آن‌ها با همان قواعد IPv4 چک می‌شود.
 *
 * hostname غیرقابل‌حل fail-open است (رفتار مکالمه‌های پیشین حفظ می‌شود؛ تحویل به
 * میزبان بدون DNS به هر حال شکست می‌خورد) — لایهٔ دوم NetworkGuard در HttpTransport
 * در زمان ارسال هدف اتصال را دوباره چک می‌کند (دفاع در عمق، DNS-rebinding تا حدی
 * پوشش داده می‌شود). رد = IntegrationWebhookEngineException.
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
        self::assertNotPrivateHost($host);

        return new self($url, $scheme === 'https', $host);
    }

    private static function redact(string $url): string
    {
        $parts = parse_url($url);

        return ($parts['scheme'] ?? '') . '://' . ($parts['host'] ?? '') . '[redacted]';
    }

    /**
     * گارد SSRF لایهٔ URL (DOC-FOLLOWUP-023) — بدون شرط اعمال می‌شود، حتی وقتی
     * میزبان در allowlist است: allowlist به میزبان اعتماد نامی می‌دهد، نه دسترسی
     * به شبکهٔ داخلی/سرویس‌های متادیتا.
     */
    private static function assertNotPrivateHost(string $host): void
    {
        foreach (self::resolveHostIps($host) as $ip) {
            if (self::isBlockedIp($ip)) {
                IntegrationWebhookEngineException::raise(
                    'میزبان وب‌هوک به نشانی خصوصی/loopback/link-local حل می‌شود — webhook host resolves to private/loopback/link-local IP (SSRF guard)',
                    ['host' => $host, 'ip' => $ip],
                );
            }
        }
    }

    /**
     * IPهای میزبان: literal (شامل شکل براکت‌دار IPv6) مستقیم، وگرنه resolve.
     *
     * @return list<string> خالی = قابل‌حل نبود → fail-open در لایهٔ URL.
     */
    private static function resolveHostIps(string $host): array
    {
        $literal = trim($host, '[]');
        if (@inet_pton($literal) !== false) {
            return [$literal];
        }
        $ips = @gethostbynamel($host);
        if (!is_array($ips)) {
            $ips = [];
        }
        $aaaa = @dns_get_record($host, DNS_AAAA);
        if (is_array($aaaa)) {
            foreach ($aaaa as $record) {
                $v6 = $record['ipv6'] ?? null;
                if (is_string($v6) && $v6 !== '') {
                    $ips[] = $v6;
                }
            }
        }

        return $ips;
    }

    private static function isBlockedIp(string $ip): bool
    {
        $bin = @inet_pton($ip);
        if ($bin === false || $bin === '') {
            return false;
        }

        return strlen($bin) === 4 ? self::isBlockedIpv4($bin) : self::isBlockedIpv6($bin);
    }

    /** @param non-empty-string $bin دقیقاً ۴ بایت */
    private static function isBlockedIpv4(string $bin): bool
    {
        foreach ([
            ['0.0.0.0', 8],      // this-network / unspecified
            ['10.0.0.0', 8],     // RFC 1918 private
            ['100.64.0.0', 10],  // CGNAT / shared address space
            ['127.0.0.0', 8],    // loopback
            ['169.254.0.0', 16], // link-local + cloud metadata (169.254.169.254)
            ['172.16.0.0', 12],  // RFC 1918 private
            ['192.168.0.0', 16], // RFC 1918 private
            ['224.0.0.0', 4],    // multicast
            ['240.0.0.0', 4],    // reserved (شامل broadcast 255.255.255.255)
        ] as [$subnet, $bits]) {
            $subnetBin = @inet_pton((string) $subnet);
            if (is_string($subnetBin) && $subnetBin !== '' && self::cidrMatch($bin, $subnetBin, (int) $bits)) {
                return true;
            }
        }

        return false;
    }

    /** @param non-empty-string $bin دقیقاً ۱۶ بایت */
    private static function isBlockedIpv6(string $bin): bool
    {
        // unspecified (::) و loopback (::1)
        $unspecified = @inet_pton('::');
        $loopback = @inet_pton('::1');
        if ($bin === $unspecified || $bin === $loopback) {
            return true;
        }
        // ULA fc00::/7 + link-local fe80::/10 + multicast ff00::/8
        $ula = @inet_pton('fc00::');
        $linkLocal = @inet_pton('fe80::');
        if ((is_string($ula) && $ula !== '' && self::cidrMatch($bin, $ula, 7))
            || (is_string($linkLocal) && $linkLocal !== '' && self::cidrMatch($bin, $linkLocal, 10))
            || ord($bin[0]) === 0xFF) {
            return true;
        }
        // IPv4-in-IPv6: ::ffff:0:0/96 (mapped)، 64:ff9b::/96 (NAT64)، ::/96 (compatible) —
        // ۴ بایت پایانی همان قواعد IPv4 را می‌گیرد.
        $mapped = @inet_pton('::ffff:0:0');
        $nat64 = @inet_pton('64:ff9b::');
        foreach ([$mapped, $nat64, $unspecified] as $prefix) {
            if (is_string($prefix) && $prefix !== '' && self::cidrMatch($bin, $prefix, 96)) {
                return self::isBlockedIpv4(substr($bin, 12, 4));
            }
        }

        return false;
    }

    /** تطبیق باینری CIDR (بدون strpos/string-match — 172.66/16 عمومی با 172.16/12 اشتباه نشود). */
    private static function cidrMatch(string $bin, string $subnetBin, int $bits): bool
    {
        $maxBits = strlen($bin) * 8;
        if ($bits <= 0) {
            return true;
        }
        if ($bits >= $maxBits) {
            return $bin === $subnetBin;
        }
        $fullBytes = intdiv($bits, 8);
        $remBits = $bits % 8;
        if ($fullBytes > 0 && substr($bin, 0, $fullBytes) !== substr($subnetBin, 0, $fullBytes)) {
            return false;
        }
        if ($remBits === 0) {
            return true;
        }
        $mask = (0xFF << (8 - $remBits)) & 0xFF;

        return ((ord($bin[$fullBytes]) ^ ord($subnetBin[$fullBytes])) & $mask) === 0;
    }
}
