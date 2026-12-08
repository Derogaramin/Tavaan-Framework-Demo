<?php

declare(strict_types=1);

namespace Tavaan\Engines\StaticAnalyzer;

use Tavaan\Engines\File\FileEngine;

/**
 * کارخانهٔ موتور تحلیل‌گر ایستا (موتور ۸۹).
 *
 * FileEngine اختیاری است: بدون آن، analyze(string) کار می‌کند (تحلیل رشته) ولی
 * analyzeFile به FileEngine نیاز دارد (PathGuard).
 */
final class StaticAnalyzerEngineFactory
{
    public static function create(?FileEngine $file = null): StaticAnalyzerEngine
    {
        return new StaticAnalyzerEngine($file);
    }
}
