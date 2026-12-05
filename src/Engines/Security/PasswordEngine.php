<?php

declare(strict_types=1);

namespace Tavaan\Engines\Security;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۲۳ — Password: رمز عبور (phase 320، security).
 *
 * hash/verify با password_hash بومی PHP؛ سنجش قدرت رمز.
 * وابستگی: engine.hashing.
 */
final class PasswordEngine extends AbstractEngine
{
    public function hash(string $plain): string
    {
        $hash = password_hash($plain, \PASSWORD_BCRYPT);
        if ($hash === false) {
            \Tavaan\Exception\Security\Password::raise('شکست درهم‌سازی رمز — password hash failure', []);
        }

        return $hash;
    }

    public function verify(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, \PASSWORD_BCRYPT);
    }

    /** سنجش قدرت: حداقل ۸ نویسه، یک حرف بزرگ، یک رقم. */
    public function isStrong(string $plain): bool
    {
        return strlen($plain) >= 8
            && preg_match('/[A-Zآ-ی]/u', $plain) === 1
            && preg_match('/\d/', $plain) === 1;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.password', version: '0.1.0', name: 'Password', persianName: 'رمز عبور', layer: 2, phase: 320, group: 'security', dependsOn: ['engine.hashing']);
    }
}
