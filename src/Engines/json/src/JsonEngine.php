<?php

declare(strict_types=1);

namespace Tavaan\Engines\Json;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\Infrastructure\Json as JsonError;

/**
 * موتور 60 — JSON: جیسون (group utility، phase 201).
 *
 * جزء تک‌وظیفهٔ کاربردی هستهٔ گام ۲؛ چرخهٔ عمر قطعی register → boot → shutdown
 * از طریق AbstractEngine. مرجع مانیفست: مانیفست بسط‌یافتهٔ رسمی در Tavaan-Docs.
 */
final class JsonEngine extends AbstractEngine
{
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
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }

    // ==== منطق کاربردی JSON (بدون silent failure) ====

    /** @param array<string, mixed>|\JsonSerializable $data */
    public static function encode(array|\JsonSerializable $data, int $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES): string
    {
        try {
            return json_encode($data, JSON_THROW_ON_ERROR | $flags);
        } catch (\JsonException $e) {
            JsonError::raise(
                'شکست کدگذاری JSON — JSON encode failed: ' . $e->getMessage(),
                ['error' => $e->getMessage()],
                $e,
            );
        }
    }

    /** @return array<string, mixed> */
    public static function decodeObject(string $json, int $flags = 0): array
    {
        try {
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR | $flags);
        } catch (\JsonException $e) {
            JsonError::raise(
                'شکست کدگشایی JSON — JSON decode failed: ' . $e->getMessage(),
                ['error' => $e->getMessage()],
                $e,
            );
        }

        if (!is_array($decoded)) {
            JsonError::raise(
                'خروجی JSON یک آبجکت/آرایه نیست — JSON decode did not yield an array',
                ['type' => get_debug_type($decoded)],
            );
        }

        return $decoded;
    }

    /** اعتبارسنجی رشتهٔ JSON (validator: خطا بلعیده می‌شود). */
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
