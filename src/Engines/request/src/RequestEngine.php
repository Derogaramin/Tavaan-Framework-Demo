<?php

declare(strict_types=1);

namespace Tavaan\Engines\Request;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۳۸ — Request: درخواست HTTP نوع‌دار و تزریقی (phase 500، presentation).
 *
 * HIGH: fromGlobals با آرگومان‌های nullable قابل تزریق است (تست بدون $_SERVER واقعی).
 * بدنه از php://input یک‌بار خوانده و کش می‌شود. accessors: body/jsonBody/cookie/
 * file/bearerToken/isMethod/isSecure/clientIp/contentType/only/except.
 * تغییرناپذیر (readonly promoted). بدون فیلتر XSS (کار نما در ۷b). standalone (وابستگی []).
 */
final class RequestEngine extends AbstractEngine
{
    public function __construct(
        private readonly string $method = 'GET',
        private readonly string $path = '/',
        private readonly array $query = [],
        private readonly array $post = [],
        private readonly RequestInput $input = new RequestInput(),
    ) {
    }

    public static function create(string $method, string $path, array $query = [], array $post = [], array $headers = []): self
    {
        return new self(
            strtoupper($method),
            '/' . ltrim($path, '/'),
            $query,
            $post,
            new RequestInput(headers: array_change_key_case($headers, \CASE_LOWER)),
        );
    }

    /**
     * ساخت از متغیرهای سراسری با تزریق‌پذیری: هر آرگومان null به سوپرگلوبال واقعی
     * برمی‌گردد؛ بدنه از php://input خوانده می‌شود (تست می‌تواند بدنه تزریق کند).
     *
     * @param array<string, mixed>|null $server
     * @param array<string, mixed>|null $get
     * @param array<string, mixed>|null $post
     * @param array<string, string>|null $cookies
     * @param array<string, mixed>|null $files
     */
    public static function fromGlobals(
        ?array $server = null,
        ?array $get = null,
        ?array $post = null,
        ?array $cookies = null,
        ?array $files = null,
        ?string $body = null,
        ?RequestConfig $config = null,
    ): self {
        $server ??= $_SERVER;
        $get ??= $_GET;
        $post ??= $_POST;
        $cookies ??= $_COOKIE;
        $files ??= $_FILES;
        $body ??= self::readInputStream();
        $headers = self::extractHeaders($server);

        return new self(
            strtoupper((string) ($server['REQUEST_METHOD'] ?? 'GET')),
            '/' . ltrim((string) (parse_url((string) ($server['REQUEST_URI'] ?? '/'), \PHP_URL_PATH) ?: '/'), '/'),
            $get,
            $post,
            new RequestInput($headers, $cookies, $files, $body, $server, $config ?? new RequestConfig()),
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function query(string $key, ?string $default = null): ?string
    {
        return isset($this->query[$key]) ? (string) $this->query[$key] : $default;
    }

    public function input(string $key, ?string $default = null): ?string
    {
        return isset($this->post[$key]) ? (string) $this->post[$key] : $default;
    }

    public function header(string $name): ?string
    {
        return $this->input->headers[strtolower($name)] ?? null;
    }

    public function contentType(): ?string
    {
        return $this->header('Content-Type');
    }

    /** ادغام query + post (شکل تخت — همهٔ ورودی‌ها). @return array<string, mixed> */
    public function all(): array
    {
        return array_merge($this->query, $this->post);
    }

    /** فقط کلیدهای خواسته‌شده از ورودی ادغام‌شده. @param list<string> $keys */
    public function only(array $keys): array
    {
        $merged = $this->all();

        return array_intersect_key($merged, array_flip($keys));
    }

    /** ورودی ادغام‌شده به‌جز کلیدهای مشخص‌شده. @param list<string> $keys */
    public function except(array $keys): array
    {
        return array_diff_key($this->all(), array_flip($keys));
    }

    /** بدنهٔ خام (کش‌شده از php://input یا تزریق‌شده). */
    public function body(): string
    {
        return $this->input->body;
    }

    /** تجزیهٔ JSON بدنه؛ شکست → null (نه استثنا). @return array<string, mixed>|null */
    public function jsonBody(): ?array
    {
        if ($this->input->body === '') {
            return null;
        }
        try {
            $decoded = json_decode($this->input->body, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    public function cookie(string $name): ?string
    {
        return isset($this->input->cookies[$name]) ? (string) $this->input->cookies[$name] : null;
    }

    /** @return array<string, mixed>|null */
    public function file(string $name): ?array
    {
        return $this->input->files[$name] ?? null;
    }

    /** استخراج Bearer token از هدر Authorization. */
    public function bearerToken(): ?string
    {
        $auth = $this->header('Authorization');
        if ($auth !== null && str_starts_with($auth, 'Bearer ')) {
            return substr($auth, 7);
        }

        return null;
    }

    public function isMethod(string $method): bool
    {
        return strtoupper($method) === $this->method;
    }

    /** امن بودن ارتباط از $_SERVER['HTTPS']. */
    public function isSecure(): bool
    {
        $https = $this->input->server['HTTPS'] ?? '';

        return $https !== '' && strtolower((string) $https) !== 'off';
    }

    /** IP کلاینت با آگاهی از پراکسی مورداعتماد (X-Forwarded-For). */
    public function clientIp(): ?string
    {
        $remote = (string) ($this->input->server['REMOTE_ADDR'] ?? '');
        if (!in_array($remote, $this->input->config->trustedProxies, true)) {
            return $remote !== '' ? $remote : null;
        }
        $fwd = $this->header('X-Forwarded-For');
        if ($fwd === null || $fwd === '') {
            return $remote !== '' ? $remote : null;
        }
        $first = trim(explode(',', $fwd)[0]);

        return $first !== '' ? $first : $remote;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.request',
            version: '0.1.0',
            name: 'Request',
            persianName: 'درخواست',
            layer: 2,
            phase: 500,
            group: 'presentation',
            dependsOn: [],
        );
    }

    // --- کمکی (private static) ---

    /** خواندن php://input یک‌بار (کش در RequestInput). */
    private static function readInputStream(): string
    {
        $raw = file_get_contents('php://input');
        return $raw === false ? '' : $raw;
    }

    /** استخراج هدرها از $_SERVER (HTTP_* + Content-Type/Content-Length). @return array<string, string> */
    private static function extractHeaders(array $server): array
    {
        $headers = [];
        foreach ($server as $key => $value) {
            if (str_starts_with((string) $key, 'HTTP_')) {
                $name = str_replace('_', '-', substr((string) $key, 5));
                $headers[strtolower($name)] = (string) $value;
            }
        }
        if (isset($server['CONTENT_TYPE'])) {
            $headers['content-type'] = (string) $server['CONTENT_TYPE'];
        }
        if (isset($server['CONTENT_LENGTH'])) {
            $headers['content-length'] = (string) $server['CONTENT_LENGTH'];
        }

        return $headers;
    }
}
