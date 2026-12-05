<?php

declare(strict_types=1);

namespace Tavaan\Core\Contracts\Kernel;

use Tavaan\Core\Contracts\EngineContract;

/**
 * قرارداد موتور پیکربندی (004-config).
 *
 * دسترسی نقطه‌دار (dot) به گروه‌های پیکربندی با پیش‌فرض و قفل.
 * مرجع: tavaan/02-موتورها/01-هسته/004-config/04-public-api.md
 */
interface ConfigContract extends EngineContract
{
    /** سلامت موتور پس از بوت (شواهد سبز دروازهٔ CI). */
    public function isHealthy(): bool;
}
