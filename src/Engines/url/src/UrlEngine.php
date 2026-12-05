<?php

declare(strict_types=1);

namespace Tavaan\Engines\Url;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۵۸ — URL: ساخت/تجزیهٔ نشانی (phase 198، utility).
 *
 * وابستگی: engine.string.
 */
final class UrlEngine extends AbstractEngine
{
    /** ساخت URL با پارامترهای پرس‌وجو. @param array<string, string|int> $params */
    public function build(string $base, array $params = []): string
    {
        if ($params === []) {
            return $base;
        }

        return $base . (str_contains($base, '?') ? '&' : '?') . http_build_query($params);
    }

    /** افزودن پارامتر به URL موجود. */
    public function addQuery(string $url, string $key, string|int $value): string
    {
        $parts = explode('?', $url, 2);
        parse_str($parts[1] ?? '', $query);
        $query[$key] = (string) $value;
        $base = $parts[0];

        return $base . '?' . http_build_query($query);
    }

    /** @return array{scheme:string, host:string, path:string, query:array<string,string>} */
    public function parse(string $url): array
    {
        $p = parse_url($url);
        if ($p === false || !isset($p['host'])) {
            \Tavaan\Exception\Infrastructure\FileWrite::raise('نشانی نامعتبر است — invalid URL: ' . $url, ['url' => $url]);
        }
        parse_str($p['query'] ?? '', $query);

        return [
            'scheme' => $p['scheme'] ?? '',
            'host' => $p['host'],
            'path' => $p['path'] ?? '/',
            'query' => array_map('strval', $query),
        ];
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.url', version: '0.1.0', name: 'URL', persianName: 'نشانی', layer: 1, phase: 198, group: 'utility', dependsOn: ['engine.string']);
    }
}
