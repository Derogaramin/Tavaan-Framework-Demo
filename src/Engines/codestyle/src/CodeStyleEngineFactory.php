<?php

declare(strict_types=1);

namespace Tavaan\Engines\CodeStyle;

use Tavaan\Engines\File\FileEngine;

/**
 * کارخانهٔ موتور سبک کد (موتور ۹۰).
 *
 * FileEngine اختیاری است: بدون آن، check(string) کار می‌کند ولی checkFile به
 * FileEngine نیاز دارد (PathGuard).
 */
final class CodeStyleEngineFactory
{
    public static function create(?FileEngine $file = null): CodeStyleEngine
    {
        return new CodeStyleEngine($file);
    }
}
