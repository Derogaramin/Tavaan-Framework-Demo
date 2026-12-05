<?php

declare(strict_types=1);

namespace Tavaan\Engines\Preload;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۷۵ — Preload: فهرست پیش‌بارگذاری opcache (فقط پروفایل full).
 * phase 740، layer 2، group server، profile full، survival non-vital.
 */
final class PreloadEngine extends AbstractEngine
{
    /** @var list<string> */
    private array $classes = [];

    public function add(string $class): void
    {
        $this->classes[] = ltrim($class, '\\');
    }

    /** @return list<string> */
    public function classes(): array
    {
        return $this->classes;
    }

    /** تولید اسکریپت پیش‌بارگذاری. */
    public function script(): string
    {
        $out = "<?php\n// Tavaan opcache preload — generated\n";
        foreach ($this->classes as $c) {
            $out .= "// preload: {$c}\n";
        }

        return $out;
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.preload',
            version: '0.1.0',
            name: 'Preload',
            persianName: 'پیش‌بارگذاری',
            contract: 'EngineContract',
            layer: 2,
            phase: 740,
            group: 'server',
            profile: ['full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
