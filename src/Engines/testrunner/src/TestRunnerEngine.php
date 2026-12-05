<?php

declare(strict_types=1);

namespace Tavaan\Engines\TestRunner;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۸۵ — Test Runner: اجراکنندهٔ تست بومی (جایگزین PHPUnit).
 * phase 1000، layer 1، group testing، profile shared+full، survival non-vital. (DoD #۲)
 */
final class TestRunnerEngine extends AbstractEngine
{
    /** @var list<array{name:string, ok:bool, message:string}> */
    private array $results = [];

    private int $assertions = 0;

    public function run(string $name, callable $test): void
    {
        try {
            $test($this);
            $this->results[] = ['name' => $name, 'ok' => true, 'message' => ''];
        } catch (\Throwable $e) {
            $this->results[] = ['name' => $name, 'ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->assertions++;
        if ($expected !== $actual) {
            throw new \RuntimeException($message !== '' ? $message : 'assertSame failed');
        }
    }

    public function assertTrue(bool $condition, string $message = ''): void
    {
        $this->assertions++;
        if ($condition !== true) {
            throw new \RuntimeException($message !== '' ? $message : 'assertTrue failed');
        }
    }

    public function assertionCount(): int
    {
        return $this->assertions;
    }

    public function count(): int
    {
        return count($this->results);
    }

    /** کد خروج: ۰ = سبز، ۱ = قرمز. */
    public function report(): int
    {
        foreach ($this->results as $r) {
            if (!$r['ok']) {
                return 1;
            }
        }

        return 0;
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.test-runner',
            version: '0.1.0',
            name: 'Test Runner',
            persianName: 'اجراکنندهٔ تست',
            contract: 'EngineContract',
            layer: 1,
            phase: 1000,
            group: 'testing',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
