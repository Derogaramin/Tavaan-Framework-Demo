<?php

declare(strict_types=1);

namespace Tavaan\Engines\File;

final class FileEngineFactory
{
    /** @return array<string, mixed> */
    private static function config(): array
    {
        $path = __DIR__ . '/../config/defaults.php';

        return is_file($path) ? (array) require $path : [];
    }

    public static function create(): FileEngine
    {
        $config = self::config();

        return new FileEngine(
            root: $config['root'] ?? null,
            dirMode: (int) ($config['dir_mode'] ?? 0755),
            allowSymlinks: (bool) ($config['allow_symlinks'] ?? false),
        );
    }
}
