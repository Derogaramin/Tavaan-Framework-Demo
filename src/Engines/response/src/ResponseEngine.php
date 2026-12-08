<?php

declare(strict_types=1);

namespace Tavaan\Engines\Response;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\Http\HeaderInjection;
use Tavaan\Exception\Http\InvalidStatus;
use Tavaan\Exception\Http\OpenRedirect;
use Tavaan\Exception\Infrastructure\Json as JsonError;

/**
 * موتور ۳۹ — Response: پاسخ HTTP نوع‌دار و امن (phase 510، presentation).
 *
 * مهارها (CRITICAL/HIGH):
 *  - تزریق هدر (CRLF): assertSafeHeader نام/مقدار را از \r و \n خالی می‌کند
 *    (سازنده + withHeader + make + redirect + json).
 *  - اعتبارسنجی وضعیت: assertStatus ۱۰۰..۵۹۹ (سازنده + make + json + redirect).
 *  - JSON: JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR (بدون fallback '{}' خاموش).
 *  - بازهدایت باز: redirect میزبان خارجی را مگر در allowlist رد می‌کند.
 * هدرها به‌صورت تغییرناپذیر با کلید یکپارچه (content-type → Content-Type) نگه‌داری می‌شوند.
 * standalone (وابستگی []).
 */
final class ResponseEngine extends AbstractEngine
{
    /**
     * @param array<string, string> $headers  هدرها (کلید یکپارچه)
     * @param list<SetCookie> $cookies
     */
    public function __construct(
        private readonly int $status = 200,
        private readonly string $body = '',
        private readonly array $headers = [],
        private readonly array $cookies = [],
        private readonly ResponseConfig $config = new ResponseConfig(),
    ) {
        $this->assertStatus($status);
        foreach ($headers as $name => $value) {
            $this->assertSafeHeader((string) $name, (string) $value);
        }
        foreach ($cookies as $cookie) {
            $this->assertSafeHeader($cookie->name, $cookie->value);
        }
    }

    public static function make(int $status, string $body, array $headers = []): self
    {
        return new self($status, $body, self::normalizeHeaders($headers));
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    /** @return list<SetCookie> */
    public function cookies(): array
    {
        return $this->cookies;
    }

    /** پاسخ تازه با هدر افزوده (تغییرناپذیری + ذخیرهٔ کلید کوچک). */
    public function withHeader(string $name, string $value): self
    {
        $this->assertSafeHeader($name, $value);
        $headers = $this->headers;
        $headers[strtolower($name)] = $value;

        return new self($this->status, $this->body, $headers, $this->cookies, $this->config);
    }

    /** پاسخ JSON: کدگذاری با JSON_THROW_ON_ERROR (بدون fallback خاموش). */
    public function json(array|\JsonSerializable $data, int $status = 200): self
    {
        $this->assertStatus($status);
        try {
            $encoded = json_encode($data, \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            JsonError::raise('شکست کدگذاری JSON — json encode failure: ' . $e->getMessage(), ['error' => $e->getMessage()], $e);
        }
        $headers = $this->headers;
        $headers['content-type'] = 'application/json; charset=utf-8';

        return new self($status, (string) $encoded, $headers, $this->cookies, $this->config);
    }

    /** بازهدایت با مهار open-redirect: میزبان خارجی مگر در allowlist رد می‌شود. */
    public function redirect(string $url, int $status = 302): self
    {
        $this->assertStatus($status);
        if ($status < 300 || $status >= 400) {
            InvalidStatus::raise('وضعیت بازهدایت باید ۳xx باشد — redirect status must be 3xx', ['status' => $status]);
        }
        $this->assertSafeRedirect($url);
        $headers = $this->headers;
        $headers['location'] = $url;

        return new self($status, '', $headers, $this->cookies, $this->config);
    }

    /** افزودن کوکی (تغییرناپذیر). */
    public function cookie(SetCookie $cookie): self
    {
        $this->assertSafeHeader($cookie->name, $cookie->value);
        $cookies = $this->cookies;
        $cookies[] = $cookie;

        return new self($this->status, $this->body, $this->headers, $cookies, $this->config);
    }

    /** ارسال واقعی به خروجی (محافظ‌دار با headers_sent). */
    public function send(): void
    {
        if (headers_sent()) {
            return;
        }
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        foreach ($this->cookies as $cookie) {
            header('Set-Cookie: ' . $cookie->toHeader());
        }
        if ($this->body !== '') {
            echo $this->body;
        }
    }

    /** بازنمایی رشته‌ای برای تست (بدون ارسال واقعی؛ کلیدها یکپارچه نمایش داده می‌شوند). */
    public function render(): string
    {
        $lines = ["HTTP/1.1 {$this->status}"];
        foreach ($this->headers as $name => $value) {
            $lines[] = $this->canonicalize($name) . ': ' . $value;
        }
        foreach ($this->cookies as $cookie) {
            $lines[] = 'Set-Cookie: ' . $cookie->toHeader();
        }
        $lines[] = '';
        $lines[] = $this->body;

        return implode("\r\n", $lines);
    }

    // --- هدرهای امنیتی ---

    public function withCsp(string $policy): self
    {
        return $this->withHeader('Content-Security-Policy', $policy);
    }

    public function withHsts(int $seconds): self
    {
        return $this->withHeader('Strict-Transport-Security', 'max-age=' . max(0, $seconds));
    }

    public function withXFrameOptions(string $value): self
    {
        return $this->withHeader('X-Frame-Options', $value);
    }

    public function withNoSniff(): self
    {
        return $this->withHeader('X-Content-Type-Options', 'nosniff');
    }

    public function withNoStore(): self
    {
        return $this->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.response',
            version: '0.1.0',
            name: 'Response',
            persianName: 'پاسخ',
            layer: 2,
            phase: 510,
            group: 'presentation',
            dependsOn: [],
        );
    }

    // --- مهارها (private) ---

    /** رد \r یا \n در نام/مقدار هدر (تزریق هدر/CRLF). */
    private function assertSafeHeader(string $name, string $value): void
    {
        if (strpbrk($name, "\r\n") !== false || strpbrk($value, "\r\n") !== false) {
            HeaderInjection::raise('تزریق هدر رد شد — CRLF in header rejected', ['name' => $name]);
        }
    }

    /** کد وضعیت باید ۱۰۰..۵۹۹ باشد. */
    private function assertStatus(int $status): void
    {
        if ($status < 100 || $status > 599) {
            InvalidStatus::raise('کد وضعیت نامعتبر — invalid status: ' . $status, ['status' => $status]);
        }
    }

    /** رد بازهدایت به میزبان خارجی نامجاز (open redirect). */
    private function assertSafeRedirect(string $url): void
    {
        // مسیر نسبی یا ریشه‌ای → همیشه مجاز.
        if ($url === '' || (str_starts_with($url, '/') && !str_starts_with($url, '//'))) {
            return;
        }
        $host = parse_url($url, \PHP_URL_HOST);
        if (is_string($host) && $host !== '' && in_array($host, $this->config->redirectAllowlist, true)) {
            return;
        }
        OpenRedirect::raise('بازهدایت به میزبان خارجی رد شد — open redirect blocked: ' . $url, ['url' => $url]);
    }

    /** یکپارچه‌سازی نام هدر: content-type → Content-Type. */
    private function canonicalize(string $name): string
    {
        $parts = explode('-', strtolower($name));
        $cased = array_map(static fn (string $p): string => ucfirst($p), $parts);

        return implode('-', $cased);
    }

    /** نرمال‌سازی هدرهای ورودی make (کلید کوچک + بازبینی CRLF). */
    private static function normalizeHeaders(array $headers): array
    {
        $out = [];
        foreach ($headers as $name => $value) {
            if (strpbrk((string) $name, "\r\n") !== false || strpbrk((string) $value, "\r\n") !== false) {
                HeaderInjection::raise('تزریق هدر رد شد — CRLF in header rejected', ['name' => (string) $name]);
            }
            $out[strtolower((string) $name)] = (string) $value;
        }

        return $out;
    }
}
