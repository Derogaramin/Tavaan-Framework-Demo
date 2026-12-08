<?php

declare(strict_types=1);

namespace Tavaan\Engines\HttpClient;

/**
 * انتزاع انتقال HTTP — برای امکان تزریق/آزمون درایورهای خروجی (پرداخت/پیامک/پست).
 *
 * این قرارداد افزون (additive) است؛ HttpClientEngine آن را پیاده می‌کند تا درایورهای
 * فارسی بتوانند به‌جای کلاس نهایی (final) روی این رابط تایپ‌هینت بزنند و در آزمون
 * با پیاده‌سازی جعلی (anonymous class) جایگزین شوند — بدون رفتار واقعی شبکه.
 */
interface HttpTransport
{
    /** @param array<string, string|int> $headers */
    public function request(string $method, string $url, ?string $body = null, array $headers = [], ?int $timeout = null): array;

    /** @param array<string, string|int> $headers */
    public function get(string $url, array $headers = []): array;

    /** @param array<string, string|int> $headers */
    public function post(string $url, string $body, array $headers = []): array;

    /** @param array<string, string|int> $headers */
    public function postJson(string $url, array $data, array $headers = []): array;
}
