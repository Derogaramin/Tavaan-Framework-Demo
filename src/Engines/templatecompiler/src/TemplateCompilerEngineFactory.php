<?php

declare(strict_types=1);

namespace Tavaan\Engines\TemplateCompiler;

use Tavaan\Engines\File\FileEngine;

/**
 * کارخانهٔ موتور کامپایلر قالب.
 *
 * وابستگی واقعی تزریق می‌شود: FileEngine (load/loadAndCompile با PathGuard).
 * هیچ‌سازی بدون آرگومان مجاز نیست.
 */
final class TemplateCompilerEngineFactory
{
    public static function create(FileEngine $file): TemplateCompilerEngine
    {
        return new TemplateCompilerEngine($file);
    }
}
