<?php

declare(strict_types=1);

namespace Tavaan\Engines\Security;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۲۹ — Secret: مدیریت رازها (phase 380، security).
 *
 * ذخیره‌سازی درون‌حافظه‌ای + خواندن از محیط؛ required بدون مقدار = استثنا.
 */
final class SecretEngine extends AbstractEngine
{
    /** @var array<string, string> */
    private array $secrets = [];

    public function set(string $key, string $value): void
    {
        $this->secrets[$key] = $value;
    }

    /** بارگذاری از متغیر محیط (اگر موجود). */
    public function loadFromEnvironment(\Tavaan\Engines\Environment $env, array $keys): void
    {
        foreach ($keys as $key) {
            $value = $env->get($key);
            if ($value !== null && $value !== '') {
                $this->secrets[$key] = $value;
            }
        }
    }

    public function get(string $key): ?string
    {
        return $this->secrets[$key] ?? null;
    }

    public function required(string $key): string
    {
        $value = $this->secrets[$key] ?? null;
        if ($value === null || $value === '') {
            \Tavaan\Exception\Configuration\ConfigNotFound::raise(
                'راز الزامی یافت نشد — required secret missing: ' . $key,
                ['key' => $key],
            );
        }

        return $value;
    }

    public function has(string $key): bool
    {
        return isset($this->secrets[$key]) && $this->secrets[$key] !== '';
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.secret', version: '0.1.0', name: 'Secret', persianName: 'راز', layer: 1, phase: 380, group: 'security', dependsOn: []);
    }
}
