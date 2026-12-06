<?php

declare(strict_types=1);

namespace Tavaan\Engines\Cookie;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Cookie\Exceptions\CookieEngineException;

/**
 * موتور ۱۳ — Cookie: ساخت/تجزیهٔ کوکی (phase 120، io).
 *
 * مهارها: اعتبارسنجی نام/مسیر/SameSite (رد تزریق \r\n و مقدارهای نامجاز)،
 * پیش‌فرض امن (Secure/HttpOnly/SameSite=Strict)، و امضای HMAC کوکی با
 * hash_equals برای تشخیص دستکاری. وابستگی: engine.request، engine.response.
 */
final class CookieEngine extends AbstractEngine
{
    private const int MAX_PARSE_LENGTH = 8192;
    /** @var list<string> */
    private const array SAME_SITE = ['Strict', 'Lax', 'None'];

    /** ساخت هدر Set-Cookie با نمایهٔ امنیتی (پیش‌فرض امن). */
    public function build(string $name, string $value, ?CookieProfile $profile = null): string
    {
        $profile = $profile ?? CookieProfile::default();
        $this->assertName($name);
        $this->assertPath($profile->path);
        $domain = $this->assertDomain($profile->domain);
        $sameSite = $this->assertSameSite($profile->sameSite);
        $parts = [$name . '=' . rawurlencode($value)];
        $parts[] = 'Max-Age=' . max(0, $profile->maxAge);
        $parts[] = 'Path=' . $profile->path;
        if ($domain !== null && $domain !== '') {
            $parts[] = 'Domain=' . $domain;
        }
        if ($profile->secure) {
            $parts[] = 'Secure';
        }
        if ($profile->httpOnly) {
            $parts[] = 'HttpOnly';
        }
        $parts[] = 'SameSite=' . $sameSite;

        return implode('; ', $parts);
    }

    /** تجزیهٔ مقدار هدر Cookie به نگاشت نام→مقدار. @return array<string, string> */
    public function parse(string $header): array
    {
        if (strlen($header) > self::MAX_PARSE_LENGTH) {
            CookieEngineException::raise('هدر کوکی بیش از حد بلند — cookie header too long: ' . strlen($header), ['length' => strlen($header)]);
        }
        $map = [];
        foreach (explode(';', $header) as $pair) {
            $parts = explode('=', trim($pair), 2);
            if (count($parts) === 2 && $parts[0] !== '') {
                $map[$parts[0]] = rawurldecode($parts[1]);
            }
        }

        return $map;
    }

    /** امضای مقدار با HMAC-SHA256 — خروجی: base64url(value) . '.' . hexmac. */
    public function sign(string $value, string $key): string
    {
        if ($key === '') {
            CookieEngineException::raise('کلید امضا خالی — empty signing key', []);
        }
        $enc = $this->base64UrlEncode($value);
        $mac = hash_hmac('sha256', $enc, $key);

        return $enc . '.' . $mac;
    }

    /** بازگشتی مقدار امضاشده؛ دستکاری/نامعتبر = null. */
    public function verify(string $signed, string $key): ?string
    {
        $parts = explode('.', $signed, 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '' || $key === '') {
            return null;
        }
        $expected = hash_hmac('sha256', $parts[0], $key);
        if (!hash_equals($expected, $parts[1])) {
            return null;
        }
        $value = $this->base64UrlDecode($parts[0]);

        return $value === null ? null : $value;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.cookie',
            version: '0.1.0',
            name: 'Cookie',
            persianName: 'کوکی',
            contract: 'EngineContract',
            layer: 2,
            phase: 120,
            group: 'io',
            dependsOn: ['engine.request', 'engine.response'],
        );
    }

    private function assertName(string $name): void
    {
        if ($name === '' || preg_match('/[=;,\s\r\n]/', $name) === 1) {
            CookieEngineException::raise('نام کوکی نامعتبر — invalid cookie name: ' . $name, ['name' => $name]);
        }
    }

    private function assertPath(string $path): void
    {
        // رد تزریق ویژگی Set-Cookie: جداکنندهٔ ; و , و فضای سفید، در کنار
        // \r\n. بدون این، path='/; Domain=evil.com' یک ویژگی Domain تزریق می‌کند.
        if (!str_starts_with($path, '/') || preg_match('/[;,\s\r\n]/', $path) === 1) {
            CookieEngineException::raise('مسیر کوکی نامعتبر — invalid cookie path: ' . $path, ['path' => $path]);
        }
    }

    private function assertDomain(?string $domain): ?string
    {
        if ($domain === null || $domain === '') {
            return $domain;
        }
        // اعتبارسنجی hostname + رد جداکننده/تزریق (؛ ، \r\n) برای جلوگیری از
        // تزریق ویژگی از طریق Domain.
        if (
            filter_var($domain, \FILTER_VALIDATE_DOMAIN, \FILTER_FLAG_HOSTNAME) === false
            || preg_match('/[;,\r\n]/', $domain) === 1
        ) {
            CookieEngineException::raise('دامنهٔ کوکی نامعتبر — invalid cookie domain: ' . $domain, ['domain' => $domain]);
        }

        return $domain;
    }

    private function assertSameSite(string $sameSite): string
    {
        foreach (self::SAME_SITE as $valid) {
            if (strcasecmp($sameSite, $valid) === 0) {
                return $valid;
            }
        }
        CookieEngineException::raise('SameSite نامجاز — invalid SameSite: ' . $sameSite, ['sameSite' => $sameSite]);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): ?string
    {
        $padded = strtr($data, '-_', '+/');
        $decoded = base64_decode($padded, true);

        return $decoded === false ? null : $decoded;
    }
}
