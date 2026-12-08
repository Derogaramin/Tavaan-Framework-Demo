<?php

declare(strict_types=1);

namespace Tavaan\Engines\Translation;

use Tavaan\Engines\File\FileEngine;

/**
 * کارخانهٔ موتور ترجمه.
 *
 * وابستگی واقعی تزریق می‌شود: FileEngine (loadFromFile با PathGuard).
 * هیچ‌سازی بدون آرگومان مجاز نیست.
 */
final class TranslationEngineFactory
{
    public static function create(FileEngine $file): TranslationEngine
    {
        return new TranslationEngine($file);
    }
}
