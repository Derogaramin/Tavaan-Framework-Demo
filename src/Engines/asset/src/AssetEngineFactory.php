<?php

declare(strict_types=1);

namespace Tavaan\Engines\Asset;

use Tavaan\Engines\File\FileEngine;

/**
 * کارخانهٔ موتور دارایی.
 *
 * وابستگی واقعی تزریق می‌شود: FileEngine (backend سیستم‌فایل) + AssetConfig.
 * هیچ‌سازی بدون آرگومان مجاز نیست (رفع TypeError کارخانهٔ صفرآرگومان).
 */
final class AssetEngineFactory
{
    public static function create(FileEngine $file, AssetConfig $config = new AssetConfig()): AssetEngine
    {
        return new AssetEngine($file, $config);
    }
}
