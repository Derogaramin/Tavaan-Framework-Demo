<?php

declare(strict_types=1);

namespace Tavaan\Engines\Deployment;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۲۴ — Deployment & CI/CD: دروازهٔ گام استقرار با قدم‌های قابل‌اجرا.
 * phase 1160، layer 2، group devops، profile shared+full، survival non-vital.
 */
final class DeploymentEngine extends AbstractEngine
{
    /** @var array<string, callable(): void> */
    private array $steps = [];

    public function step(string $name, callable $check): void
    {
        $this->steps[$name] = $check;
    }

    /** @return list<string> قدم‌های شکست‌خورده (خالی = دروازه سبز) */
    public function runGate(): array
    {
        $failed = [];
        foreach ($this->steps as $name => $check) {
            try {
                $check();
            } catch (\Throwable $e) {
                $failed[] = $name . ': ' . $e->getMessage();
            }
        }

        return $failed;
    }

    public function stepCount(): int
    {
        return count($this->steps);
    }

    /** @return list<string> */
    public function stepNames(): array
    {
        return array_keys($this->steps);
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.deployment',
            version: '0.1.0',
            name: 'Deployment & CI/CD',
            persianName: 'استقرار و CI/CD',
            contract: 'EngineContract',
            layer: 2,
            phase: 1160,
            group: 'devops',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
