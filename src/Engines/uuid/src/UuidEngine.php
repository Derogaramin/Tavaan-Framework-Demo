<?php

declare(strict_types=1);

namespace Tavaan\Engines\Uuid;

use Tavaan\Core\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۵۶ — UUID: شناسهٔ یکتای جهانی نسخهٔ ۴ (phase 190، utility).
 * واحد چندفایلی (مهاجرت‌شده از src/Engines/Io/UuidEngine.php).
 */
final class UuidEngine extends AbstractEngine implements UuidContract
{
    public function v4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);

        return sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20, 12));
    }

    public function isValid(string $uuid): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', strtolower($uuid)) === 1;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.uuid',
            version: '0.1.0',
            name: 'UUID',
            persianName: 'شناسهٔ یکتا',
            contract: 'EngineContract',
            layer: 0,
            phase: 190,
            group: 'utility',
        );
    }
}
