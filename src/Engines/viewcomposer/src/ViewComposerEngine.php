<?php

declare(strict_types=1);

namespace Tavaan\Engines\ViewComposer;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۰۲ — View Composer: تزریق دادهٔ مشترک (phase 545، presentation).
 *
 * کامپوزر هر نما: callable(داده) → دادهٔ غنی‌شده.
 * وابستگی: engine.view.
 */
final class ViewComposerEngine extends AbstractEngine
{
    /** @var array<string, list<callable>> */
    private array $composers = [];

    public function composer(string $view, callable $composer): void
    {
        $this->composers[$view][] = $composer;
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function compose(string $view, array $data): array
    {
        foreach ($this->composers[$view] ?? [] as $composer) {
            $extra = $composer($data);
            if (is_array($extra)) {
                $data = [...$data, ...$extra];
            }
        }

        return $data;
    }

    public function count(string $view): int
    {
        return count($this->composers[$view] ?? []);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.view-composer', version: '0.1.0', name: 'View Composer', persianName: 'آهنگساز نما', layer: 2, phase: 545, group: 'presentation', dependsOn: ['engine.view']);
    }
}
