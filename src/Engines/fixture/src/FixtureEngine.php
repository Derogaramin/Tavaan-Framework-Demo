<?php

declare(strict_types=1);

namespace Tavaan\Engines\Fixture;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\InfrastructureException;

/**
 * موتور ۸۸ — Fixture: ذخیره و بازیابی دادهٔ تست تکرارپذیر.
 * phase 1030، layer 1، group testing، profile shared+full، survival non-vital.
 */
final class FixtureEngine extends AbstractEngine
{
    /** @var array<string, mixed> */
    private array $fixtures = [];

    public function set(string $name, mixed $data): void
    {
        $this->fixtures[$name] = $data;
    }

    public function get(string $name): mixed
    {
        if (!isset($this->fixtures[$name])) {
            InfrastructureException::raise('فیچر یافت نشد — fixture not found: ' . $name, ['fixture' => $name]);
        }

        return $this->fixtures[$name];
    }

    public function has(string $name): bool
    {
        return isset($this->fixtures[$name]);
    }

    public function clear(): void
    {
        $this->fixtures = [];
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.fixture',
            version: '0.1.0',
            name: 'Fixture',
            persianName: 'فیچر',
            contract: 'EngineContract',
            layer: 1,
            phase: 1030,
            group: 'testing',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
