<?php

declare(strict_types=1);

namespace Tavaan\Engines\FileCacheDriver;

use Tavaan\Engines\File\FileEngine;

/**
 * کارخانهٔ FileCacheDriver — ساخت و بوتِ FileEngine پیش‌فرض + تزریق.
 *
 * رفع ①: پیش‌تر create() با new FileCacheDriverEngine() بدون FileEngine فراخوانی
 * می‌شد که هر set/get/has/delete → «file engine missing» می‌کرد. اکنون یک
 * FileEngine پیش‌فرض (خواندن root/dir_mode از config/defaults.php) ساخته،
 * register و boot می‌شود و به درایور تزریق می‌گردد.
 */
final class FileCacheDriverEngineFactory
{
    /** @return array<string, mixed> */
    private static function config(): array
    {
        $path = __DIR__ . '/../config/defaults.php';

        return is_file($path) ? (array) require $path : [];
    }

    public static function create(): FileCacheDriverEngine
    {
        $config = self::config();
        $file = new FileEngine(
            root: $config['root'] ?? null,
            dirMode: (int) ($config['dir_mode'] ?? 0755),
        );
        $file->register();
        $file->boot();

        return new FileCacheDriverEngine($file);
    }
}
