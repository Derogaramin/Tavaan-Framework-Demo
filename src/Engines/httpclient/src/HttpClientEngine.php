<?php

declare(strict_types=1);

namespace Tavaan\Engines\HttpClient;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\HttpClient\Exceptions\HttpClientEngineException;
use Tavaan\Exception\Infrastructure\Network;

/**
 * موتور ۸ — Http Client: درخواست خروجی با curl (phase 70، io).
 *
 * مهارهای امنیتی: اعتبارسنجی SSRF (NetworkGuard — طرح/میزبان)، محدودسازی
 * طرح‌ها به http|https، تأیید گواهی SSL، رد تزریق سرآیند (\r\n)، و پیگیری
 * تغییرمسیر در PHP با بازاعتبارسنجی هر Location (سقف maxRedirects).
 * طرح file:// و گopher و میزبان‌های لوکال/خصوصی/متادیتا مسدودند.
 * وابستگی: بدون (engine.stream حذف شد — استفاده نمی‌کرد).
 */
final class HttpClientEngine extends AbstractEngine
{
    private readonly NetworkGuard $guard;

    public function __construct(
        bool $allowLoopback = false,
        private readonly ?string $caInfo = null,
        private readonly int $connectTimeout = 5,
        private readonly int $timeout = 15,
        private readonly int $maxRedirects = 5,
    ) {
        $this->guard = new NetworkGuard($allowLoopback);
    }

    /** @param array<string, string|int> $headers */
    public function request(string $method, string $url, ?string $body = null, array $headers = [], ?int $timeout = null): array
    {
        $this->guard->validateUrl($url);
        $cleanHeaders = $this->validateHeaders($headers);
        $current = $url;
        $currentMethod = strtoupper($method);
        $currentBody = $body;
        $max = $this->maxRedirects;
        for ($hop = 0; $hop <= $max; $hop++) {
            $response = $this->execute($currentMethod, $current, $currentBody, $cleanHeaders, $timeout ?? $this->timeout);
            if ($hop < $max && $response['status'] >= 300 && $response['status'] < 400 && isset($response['headers']['location'])) {
                $next = $this->guard->resolveRedirect($current, (string) $response['headers']['location']);
                $this->guard->validateUrl($next);
                $current = $next;
                $currentMethod = 'GET';
                $currentBody = null;
                continue;
            }

            return $response;
        }
        Network::raise('سقف تغییرمسیر — too many redirects: ' . $this->maxRedirects, ['url' => $url, 'max' => $this->maxRedirects]);
    }

    /** @param array<string, string> $headers */
    public function get(string $url, array $headers = []): array
    {
        return $this->request('GET', $url, null, $headers);
    }

    public function post(string $url, string $body, array $headers = []): array
    {
        return $this->request('POST', $url, $body, $headers);
    }

    public function postJson(string $url, array $data, array $headers = []): array
    {
        $headers['Content-Type'] = 'application/json';

        return $this->post($url, json_encode($data, JSON_UNESCAPED_UNICODE) ?: '{}', $headers);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.http-client',
            version: '0.1.0',
            name: 'Http Client',
            persianName: 'سرویس‌گیرندهٔ HTTP',
            contract: 'EngineContract',
            layer: 2,
            phase: 70,
            group: 'io',
            dependsOn: [],
        );
    }

    /**
     * @param array<string, string|int> $headers
     *
     * @return array<string, string>
     */
    private function validateHeaders(array $headers): array
    {
        $clean = [];
        foreach ($headers as $name => $value) {
            $n = (string) $name;
            $v = (string) $value;
            if (str_contains($n, "\r") || str_contains($n, "\n") || str_contains($v, "\r") || str_contains($v, "\n")) {
                HttpClientEngineException::raise('تزریق سرآیند مسدود — header CRLF injection: ' . $n, ['header' => $n]);
            }
            $clean[$n] = $v;
        }

        return $clean;
    }

    /** @param array<string, string> $headers */
    private function execute(string $method, string $url, ?string $body, array $headers, int $timeout): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            Network::raise('شکست آغاز curl — curl init failure', ['url' => $url]);
        }
        $responseHeaders = [];
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }
        $options = [
            \CURLOPT_CUSTOMREQUEST => $method,
            \CURLOPT_RETURNTRANSFER => true,
            \CURLOPT_TIMEOUT => $timeout,
            \CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
            \CURLOPT_FOLLOWLOCATION => false,
            \CURLOPT_PROTOCOLS => \CURLPROTO_HTTP | \CURLPROTO_HTTPS,
            \CURLOPT_REDIR_PROTOCOLS => \CURLPROTO_HTTP | \CURLPROTO_HTTPS,
            \CURLOPT_SSL_VERIFYPEER => true,
            \CURLOPT_SSL_VERIFYHOST => 2,
            \CURLOPT_HTTPHEADER => $headerLines,
            \CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$responseHeaders): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }

                return strlen($line);
            },
        ];
        if ($this->caInfo !== null) {
            $options[\CURLOPT_CAINFO] = $this->caInfo;
        }
        if ($body !== null) {
            $options[\CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($ch, $options);
        $result = curl_exec($ch);
        if ($result === false) {
            $error = curl_error($ch);
            curl_close($ch);
            Network::raise('خطای انتقال شبکه — network transfer error: ' . $error, ['url' => $url]);
        }
        $status = (int) curl_getinfo($ch, \CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        return ['status' => $status, 'body' => (string) $result, 'headers' => $responseHeaders];
    }
}
