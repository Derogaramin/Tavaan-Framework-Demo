<?php

declare(strict_types=1);

namespace Tavaan\Engines\HttpClient;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۸ — Http Client: درخواست خروجی با curl (phase 70، io).
 *
 * بدون silent failure؛ خطای انتقال = Network. پشتیبانی GET/POST/JSON و هدر سفارشی.
 * وابستگی: engine.stream.
 */
final class HttpClientEngine extends AbstractEngine
{
    /** @return array{status:int, body:string, headers:array<string,string>} */
    public function request(string $method, string $url, ?string $body = null, array $headers = [], int $timeout = 15): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            \Tavaan\Exception\Infrastructure\Network::raise('شکست آغاز curl — curl init failure', ['url' => $url]);
        }
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_HEADERFUNCTION => static function ($ch, $line) use (&$responseHeaders): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }

                return strlen($line);
            },
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $responseHeaders = [];
        $result = curl_exec($ch);
        if ($result === false) {
            $error = curl_error($ch);
            curl_close($ch);
            \Tavaan\Exception\Infrastructure\Network::raise('خطای انتقال شبکه — network transfer error: ' . $error, ['url' => $url]);
        }
        $status = (int) curl_getinfo($ch, \CURLINFO_RESPONSE_CODE);
        if ($status === 0 && str_starts_with($url, "file://")) {
            $status = 200; // طرح file:// وضعیت HTTP ندارد؛ موفقیت انتقال = 200
        }
        curl_close($ch);

        return ['status' => $status, 'body' => (string) $result, 'headers' => $responseHeaders];
    }

    /** @return array{status:int, body:string, headers:array<string,string>} */
    public function get(string $url, array $headers = []): array
    {
        return $this->request('GET', $url, null, $headers);
    }

    /** @return array{status:int, body:string, headers:array<string,string>} */
    public function post(string $url, string $body, array $headers = []): array
    {
        return $this->request('POST', $url, $body, $headers);
    }

    /** @return array{status:int, body:string, headers:array<string,string>} */
    public function postJson(string $url, array $data, array $headers = []): array
    {
        $headers['Content-Type'] = 'application/json';

        return $this->post($url, json_encode($data, JSON_UNESCAPED_UNICODE) ?: '{}', $headers);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.http-client', version: '0.1.0', name: 'Http Client', persianName: 'سرویس‌گیرندهٔ HTTP', layer: 2, phase: 70, group: 'io', dependsOn: ['engine.stream']);
    }
}
