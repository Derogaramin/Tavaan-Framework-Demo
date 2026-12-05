<?php

declare(strict_types=1);

namespace Tavaan\Core\Contracts\Kernel;

use Tavaan\Core\Contracts\EngineContract;

/**
 * قرارداد موتور بارگذار خودکار (002-autoloader).
 *
 * بارگذاری خودکار کلاس‌ها بدون Composer؛ نگاشت PSR-4 بومی + نقشهٔ کلاس.
 * مرجع: tavaan/02-موتورها/01-هسته/002-autoloader/04-public-api.md
 */
interface AutoloaderContract extends EngineContract
{
    /** سلامت موتور پس از بوت (شواهد سبز دروازهٔ CI). */
    public function isHealthy(): bool;
}
