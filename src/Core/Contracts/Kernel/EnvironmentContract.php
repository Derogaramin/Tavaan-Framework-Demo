<?php

declare(strict_types=1);

namespace Tavaan\Core\Contracts\Kernel;

use Tavaan\Core\Contracts\EngineContract;

/**
 * قرارداد موتور محیط (003-environment).
 *
 * دسترسی نوع‌دار به متغیرهای محیط با مقدار پیش‌فرض و اعتبارسنجی.
 * مرجع: tavaan/02-موتورها/01-هسته/003-environment/04-public-api.md
 */
interface EnvironmentContract extends EngineContract
{
    /** سلامت موتور پس از بوت (شواهد سبز دروازهٔ CI). */
    public function isHealthy(): bool;
}
