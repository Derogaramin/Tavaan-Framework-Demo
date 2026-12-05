<?php

declare(strict_types=1);

namespace Tavaan\Engines\Quality;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۹۰ — Code Style: بررسی‌گر سبک کد بومی (طول خط، tab، فاصلهٔ پایانی).
 * phase 1050، layer 2، group code-quality، profile shared+full، survival non-vital. (DoD #۳)
 */
final class CodeStyleEngine extends AbstractEngine
{
    private const MAX_LINE_LENGTH = 120;

    /** @return list<string> */
    public function check(string $source): array
    {
        $issues = [];
        $lines = explode("\n", $source);
        foreach ($lines as $i => $line) {
            $num = $i + 1;
            if (strlen($line) > self::MAX_LINE_LENGTH) {
                $issues[] = 'line ' . $num . ': طول > ' . self::MAX_LINE_LENGTH;
            }
            if (preg_match('/\t/', $line)) {
                $issues[] = 'line ' . $num . ': tab ممنوع';
            }
            if (preg_match('/[ \t]+$/', $line)) {
                $issues[] = 'line ' . $num . ': فاصلهٔ پایانی';
            }
        }

        return $issues;
    }

    /** @return list<string> */
    public function checkFile(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        return $this->check((string) file_get_contents($path));
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.code-style',
            version: '0.1.0',
            name: 'Code Style',
            persianName: 'سبک کد',
            contract: 'EngineContract',
            layer: 2,
            phase: 1050,
            group: 'code-quality',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
