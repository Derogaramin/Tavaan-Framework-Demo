<?php

declare(strict_types=1);

namespace Tavaan\Engines\View;

use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\TemplateCompiler\TemplateCompilerEngine;

/**
 * کارخانهٔ موتور نما.
 *
 * وابستگی واقعی تزریق می‌شود: TemplateCompilerEngine (الزامی) + FileEngine
 * (اختیاری؛ برای addPath فایلسیستمی). هیچ‌سازی بدون آرگومان مجاز نیست
 * (رفع TypeError کارخانهٔ صفرآرگومان — ctor به کامپایلر وابسته بود).
 */
final class ViewEngineFactory
{
    public static function create(TemplateCompilerEngine $compiler, ?FileEngine $file = null): ViewEngine
    {
        return new ViewEngine($compiler, $file);
    }
}
