<?php

declare(strict_types=1);

namespace Tavaan\Engines\DeprecationGuard;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۹۱ — Deprecation Guard: رد فراخوانی توابع منسوخ‌شده.
 * phase 1060، layer 2، group code-quality، profile shared+full، survival non-vital. (DoD #۴)
 */
final class DeprecationGuardEngine extends AbstractEngine
{
    /** @var array<string, string> fn => جایگزین */
    private array $deprecated = [
        'mysql_connect' => 'use PDO',
        'mysql_query' => 'use PDO',
        'mysql_fetch_array' => 'use PDOStatement::fetch',
        'create_function' => 'use closures',
        'each' => 'use foreach',
        'ereg' => 'use preg_match',
        'eregi' => 'use preg_match',
        'split' => 'use preg_split',
        'session_register' => 'use $_SESSION',
        'mcrypt_encrypt' => 'use OpenSSL/Sodium',
    ];

    /** @return list<string> فراخوانی‌های منسوخ‌شدهٔ یافت‌شده */
    public function scan(string $source): array
    {
        $found = [];
        foreach ($this->deprecated as $fn => $alt) {
            if (preg_match('/\b' . preg_quote($fn, '/') . '\s*\(/', $source)) {
                $found[] = $fn . ' (deprecated: ' . $alt . ')';
            }
        }

        return $found;
    }

    /** @return list<string> */
    public function scanFile(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        return $this->scan((string) file_get_contents($path));
    }

    public function add(string $fn, string $alternative): void
    {
        $this->deprecated[$fn] = $alternative;
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.deprecation-guard',
            version: '0.1.0',
            name: 'Deprecation Guard',
            persianName: 'محافظ منسوخی',
            contract: 'EngineContract',
            layer: 2,
            phase: 1060,
            group: 'code-quality',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
