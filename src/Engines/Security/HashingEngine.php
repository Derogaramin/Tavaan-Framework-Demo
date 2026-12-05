<?php

declare(strict_types=1);

namespace Tavaan\Engines\Security;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۲۲ — Hashing: درهم‌سازی امن (phase 310، security).
 *
 * SHA-256، HMAC و مقایسهٔ زمان-ثابت hash_equals.
 */
final class HashingEngine extends AbstractEngine
{
    public function sha256(string $data): string
    {
        return hash('sha256', $data);
    }

    public function hmac(string $data, string $key): string
    {
        return hash_hmac('sha256', $data, $key);
    }

    /** مقایسهٔ زمان-ثابت دو هش. */
    public function safeCompare(string $known, string $provided): bool
    {
        return hash_equals($known, $provided);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.hashing', version: '0.1.0', name: 'Hashing', persianName: 'درهم‌سازی', layer: 1, phase: 310, group: 'security', dependsOn: []);
    }
}
