<?php

declare(strict_types=1);

namespace Tavaan\Engines\Assertion;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۸۶ — Assertion: کتابخانهٔ ادعای مستقل.
 * phase 1010، layer 0، group testing، profile shared+full، survival non-vital.
 */
final class AssertionEngine extends AbstractEngine
{
    public function equal(mixed $expected, mixed $actual): bool
    {
        return $expected === $actual;
    }

    public function true(bool $condition): bool
    {
        return $condition === true;
    }

    public function false(bool $condition): bool
    {
        return $condition === false;
    }

    public function throws(string $exceptionClass, callable $fn): bool
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            return $e instanceof $exceptionClass;
        }

        return false;
    }

    public function contains(string $haystack, string $needle): bool
    {
        return $needle !== '' && str_contains($haystack, $needle);
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.assertion',
            version: '0.1.0',
            name: 'Assertion',
            persianName: 'ادعا',
            contract: 'EngineContract',
            layer: 0,
            phase: 1010,
            group: 'testing',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
