<?php

declare(strict_types=1);

namespace Tavaan\Engines\Utility;

use Tavaan\Contracts\EngineContract;
use Tavaan\Contracts\LifecycleContract;
use Tavaan\Contracts\Manifest;

/**
 * موتور 60 — JSON: جیسون (group utility، phase 201).
 *
 * جزء تک‌وظیفهٔ کاربردی هستهٔ گام ۲؛ چرخهٔ عمر قطعی register → boot → shutdown.
 * مرجع مانیفست: مانیفست بسط‌یافتهٔ رسمی در Tavaan-Docs.
 */
final class JsonEngine implements EngineContract
{
    private string $state = LifecycleContract::STATE_NEW;

    public function register(): void
    {
        $this->state = LifecycleContract::STATE_REGISTERED;
    }

    public function boot(): void
    {
        $this->state = LifecycleContract::STATE_BOOTED;
    }

    public function shutdown(): void
    {
        $this->state = LifecycleContract::STATE_SHUTDOWN;
    }

    public function state(): string
    {
        return $this->state;
    }

    public function isHealthy(): bool
    {
        return $this->state === LifecycleContract::STATE_BOOTED;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.json',
            version: '0.1.0',
            name: 'JSON',
            persianName: 'جیسون',
            contract: 'EngineContract',
            layer: 0,
            phase: 201,
            group: 'utility',
            dependsOn: [],
        );
    }

    // ==== منطق کاربردی JSON (بدون silent failure) ====

    /** @param array<string, mixed>|\JsonSerializable $data */
    public static function encode(array|\JsonSerializable $data, int $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES): string
    {
        $json = json_encode($data, $flags);
        if ($json === false) {
            throw new \Tavaan\Exception\Infrastructure\Json(
                'شکست کدگذاری JSON — JSON encode failed: ' . (json_last_error_msg()),
                ['error' => json_last_error()],
            );
        }

        return $json;
    }

    /** @return array<string, mixed> */
    public static function decodeObject(string $json): array
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            throw new \Tavaan\Exception\Infrastructure\Json(
                'شکست کدگشایی JSON — JSON decode failed: ' . (json_last_error_msg()),
                ['error' => json_last_error()],
            );
        }

        return $decoded;
    }

    /** اعتبارسنجی رشتهٔ JSON. */
    public static function isValid(string $json): bool
    {
        try {
            json_decode($json, true, 512, JSON_THROW_ON_ERROR);

            return true;
        } catch (\JsonException) {
            return false;
        }
    }
}
