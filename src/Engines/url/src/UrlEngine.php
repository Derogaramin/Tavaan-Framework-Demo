<?php

declare(strict_types=1);

namespace Tavaan\Engines\Url;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Url\Exceptions\UrlEngineException;

/**
 * موتور ۵۸ — URL: ساخت/تجزیهٔ نشانی (phase 198، utility).
 *
 * مهارها: parseStrict (رد طرح‌های غیرمجاز و میزبان نامعتبر)، isSafeRedirect
 * (پیشگیری از بازگردانی باز)، و استفاده از PHP_QUERY_RFC3986.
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
        $query = http_build_query($params, '', '&', \PHP_QUERY_RFC3986);

        return $base . (str_contains($base, '?') ? '&' : '?') . $query;
    }

    /** افزودن پارامتر به URL موجود. @return array<string, string|int> */
    public function addQuery(string $url, string $key, string|int $value): string
    {
        $parts = explode('?', $url, 2);
        $query = [];
        if (isset($parts[1])) {
            parse_str($parts[1], $query);
        }
        $query[$key] = $value;

        return $parts[0] . '?' . http_build_query($query, '', '&', \PHP_QUERY_RFC3986);
    }

    /** @return array{scheme:string, host:string, path:string, query:array<string,string>} */
    public function parse(string $url): array
    {
        $p = parse_url($url);
        if ($p === false || !isset($p['host']) || $p['host'] === '') {
            UrlEngineException::raise('نشانی نامعتبر است — invalid URL: ' . $url, ['url' => $url]);
        }
        $query = [];
        if (isset($p['query'])) {
            parse_str($p['query'], $query);
        }

        return [
            'scheme' => (string) ($p['scheme'] ?? ''),
            'host' => (string) $p['host'],
            'path' => (string) ($p['path'] ?? '/'),
            'query' => array_map('strval', $query),
        ];
    }

    /**
     * تجزیهٔ سخت‌گیرانه: تنها طرح‌های مجاز و میزبان معتبر پذیرفته می‌شوند.
     *
     * @param list<string> $allowSchemes
     *
     * @return array{scheme:string, host:string, path:string, query:array<string,string>}
     */
    public function parseStrict(string $url, array $allowSchemes = ['http', 'https']): array
    {
        $p = parse_url($url);
        if ($p === false || !isset($p['scheme'], $p['host']) || $p['host'] === '') {
            UrlEngineException::raise('نشانی نامعتبر است — invalid URL: ' . $url, ['url' => $url]);
        }
        $scheme = strtolower((string) $p['scheme']);
        if (!in_array($scheme, $allowSchemes, true)) {
            UrlEngineException::raise('طرح غیرمجاز — scheme not allowed: ' . $scheme, ['url' => $url, 'scheme' => $scheme]);
        }
        if (filter_var($p['host'], \FILTER_VALIDATE_DOMAIN) === false && filter_var($p['host'], \FILTER_VALIDATE_IP) === false) {
            UrlEngineException::raise('میزبان نامعتبر — invalid host: ' . $p['host'], ['url' => $url, 'host' => $p['host']]);
        }
        $query = [];
        if (isset($p['query'])) {
            parse_str($p['query'], $query);
        }

        return [
            'scheme' => $scheme,
            'host' => (string) $p['host'],
            'path' => (string) ($p['path'] ?? '/'),
            'query' => array_map('strval', $query),
        ];
    }

    /** آیا نشانی برای بازگردانی امن است؟ (طرح http/https + میزبان در فهرست مجاز). */
    public function isSafeRedirect(string $url, array $allowHosts): bool
    {
        $p = parse_url($url);
        if ($p === false || !isset($p['host'])) {
            return false;
        }
        $scheme = strtolower((string) ($p['scheme'] ?? ''));
        if ($scheme !== '' && $scheme !== 'http' && $scheme !== 'https') {
            return false;
        }

        return in_array(strtolower((string) $p['host']), $allowHosts, true);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.url',
            version: '0.1.0',
            name: 'URL',
            persianName: 'نشانی',
            contract: 'EngineContract',
            layer: 1,
            phase: 198,
            group: 'utility',
            dependsOn: ['engine.string'],
        );
    }
}
