<?php

declare(strict_types=1);

namespace Tavaan\Engines\Server;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۷۶ — CLI: خط فرمان بومی با ثبت و اجرای دستورات.
 * phase 750، layer 2، group server، profile shared+full، survival vital.
 */
final class CliEngine extends AbstractEngine
{
    /** @var array<string, callable(array<int,string>): void> */
    private array $commands = [];

    public function command(string $name, callable $handler): void
    {
        $this->commands[$name] = $handler;
    }

    /** @param array<int,string> $argv */
    public function run(array $argv): int
    {
        $name = $argv[1] ?? '';
        if (!isset($this->commands[$name])) {
            return 1; // دستور ناشناخته
        }
        ($this->commands[$name])(array_slice($argv, 2));

        return 0;
    }

    /** @return list<string> */
    public function commands(): array
    {
        return array_keys($this->commands);
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.cli',
            version: '0.1.0',
            name: 'CLI',
            persianName: 'خط فرمان',
            contract: 'EngineContract',
            layer: 2,
            phase: 750,
            group: 'server',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
