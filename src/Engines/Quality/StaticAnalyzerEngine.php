<?php

declare(strict_types=1);

namespace Tavaan\Engines\Quality;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۸۹ — Static Analyzer: تحلیل‌گر ایستای بومی (قواعد امنیتی/کیفیتی).
 * phase 1040، layer 2، group code-quality، profile shared+full، survival non-vital. (DoD #۳)
 */
final class StaticAnalyzerEngine extends AbstractEngine
{
    /** @return list<string> نقض‌ها */
    public function analyze(string $source): array
    {
        $violations = [];
        if (preg_match('/\beval\s*\(/', $source)) {
            $violations[] = 'eval forbidden';
        }
        if (preg_match('/\b(exit|die)\s*\(/', $source)) {
            $violations[] = 'exit/die forbidden in libraries';
        }
        if (preg_match('/\bvar_dump\s*\(/', $source)) {
            $violations[] = 'var_dump forbidden';
        }
        if (preg_match('/\bunserialize\s*\(/', $source)) {
            $violations[] = 'unserialize forbidden (security)';
        }
        if (preg_match('/\b`/', $source) && preg_match('/`[^`]+`/', $source)) {
            $violations[] = 'backtick shell execution forbidden';
        }

        return $violations;
    }

    /** @return list<string> */
    public function analyzeFile(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        return $this->analyze((string) file_get_contents($path));
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.static-analyzer',
            version: '0.1.0',
            name: 'Static Analyzer',
            persianName: 'تحلیل‌گر ایستا',
            contract: 'EngineContract',
            layer: 2,
            phase: 1040,
            group: 'code-quality',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
