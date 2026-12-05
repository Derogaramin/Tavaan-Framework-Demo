<?php

declare(strict_types=1);

namespace Tavaan\Engines\ValueObject;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۹۸ — Value Object: پایهٔ اشیای مقدار تغییرناپذیر با برابری و هش.
 * phase 1130، layer 1، group domain، profile shared+full، survival vital.
 */
final class ValueObjectEngine extends AbstractEngine
{
    /** @param array<string, mixed> $a @param array<string, mixed> $b */
    public function equals(array $a, array $b): bool
    {
        return $a === $b;
    }

    /** @param array<string, mixed> $value */
    public function hash(array $value): string
    {
        return hash('sha256', (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /** @param array<string, mixed> $value */
    public function freeze(array $value): object
    {
        return new readonly class($value) {
            public function __construct(public readonly array $value)
            {
            }
        };
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.value-object',
            version: '0.1.0',
            name: 'Value Object',
            persianName: 'شیء مقدار',
            contract: 'EngineContract',
            layer: 1,
            phase: 1130,
            group: 'domain',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
