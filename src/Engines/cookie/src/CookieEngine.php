<?php

declare(strict_types=1);

namespace Tavaan\Engines\Cookie;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۳ — Cookie: ساخت/تجزیهٔ کوکی (phase 120، io).
 *
 * ساخت هدر Set-Cookie با پرچم‌های امن و تجزیهٔ هدر کوکی.
 * وابستگی: engine.request، engine.response (مقدارهای مرجع).
 */
final class CookieEngine extends AbstractEngine
{
    /** ساخت هدر Set-Cookie. */
    public function build(string $name, string $value, int $maxAge = 3600, string $path = '/', bool $secure = true, bool $httpOnly = true, string $sameSite = 'Strict'): string
    {
        if ($name === '' || preg_match('/[=;\\s]/', $name) === 1) {
            \Tavaan\Exception\Infrastructure\FileWrite::raise('نام کوکی نامعتبر — invalid cookie name: ' . $name, ['name' => $name]);
        }
        $parts = [$name . '=' . rawurlencode($value)];
        $parts[] = 'Max-Age=' . max(0, $maxAge);
        $parts[] = 'Path=' . $path;
        if ($secure) {
            $parts[] = 'Secure';
        }
        if ($httpOnly) {
            $parts[] = 'HttpOnly';
        }
        $parts[] = 'SameSite=' . $sameSite;

        return implode('; ', $parts);
    }

    /** تجزیهٔ مقدار هدر Cookie به نگاشت نام→مقدار. @return array<string, string> */
    public function parse(string $header): array
    {
        $map = [];
        foreach (explode(';', $header) as $pair) {
            $parts = explode('=', trim($pair), 2);
            if (count($parts) === 2 && $parts[0] !== '') {
                $map[$parts[0]] = rawurldecode($parts[1]);
            }
        }

        return $map;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.cookie', version: '0.1.0', name: 'Cookie', persianName: 'کوکی', layer: 2, phase: 120, group: 'io', dependsOn: ['engine.request', 'engine.response']);
    }
}
