<?php

declare(strict_types=1);

namespace Tavaan\Engines\DeprecationGuard;

use Tavaan\Engines\Config;
use Tavaan\Engines\File\FileEngine;

/**
 * کارخانهٔ موتور محافظ منسوخی (موتور ۹۱).
 *
 * FileEngine و Config اختیاری‌اند: بدون FileEngine، scan(string) کار می‌کند ولی
 * scanFile به FileEngine نیاز دارد (PathGuard).
 */
final class DeprecationGuardEngineFactory
{
    public static function create(
        ?FileEngine $file = null,
        ?Config $config = null,
    ): DeprecationGuardEngine {
        return new DeprecationGuardEngine($file, $config);
    }
}
