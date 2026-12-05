<?php

declare(strict_types=1);

namespace Tavaan\Engines\Security;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۲۶ — CSRF: توکن ضدجعل (phase 350، security).
 *
 * تولید/چرخش توکن و مقایسهٔ زمان-ثابت؛ ناموفق = استثنای Csrf.
 * وابستگی: engine.session.
 */
final class CsrfEngine extends AbstractEngine
{
    public const SESSION_KEY = '_csrf_token';

    public function __construct(private readonly \Tavaan\Engines\Security\SessionEngine $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get(self::SESSION_KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    /** اعتبارسنجی توکن ارائه‌شده؛ ناموفق = استثنای Csrf. */
    public function validate(?string $provided): void
    {
        $expected = $this->token();
        if (!is_string($provided) || $provided === '' || !hash_equals($expected, $provided)) {
            \Tavaan\Exception\Access\Csrf::raise('توکن CSRF نامعتبر — invalid CSRF token', []);
        }
    }

    /** چرخش توکن (پس از لاگین و رخدادهای امنیتی). */
    public function rotate(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->session->set(self::SESSION_KEY, $token);

        return $token;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.csrf', version: '0.1.0', name: 'CSRF', persianName: 'ضدجعل درخواست', layer: 2, phase: 350, group: 'security', dependsOn: ['engine.session']);
    }
}
