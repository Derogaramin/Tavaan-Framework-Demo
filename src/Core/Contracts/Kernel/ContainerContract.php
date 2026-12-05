<?php

declare(strict_types=1);

namespace Tavaan\Core\Contracts\Kernel;

use Tavaan\Core\Contracts\EngineContract;

/**
 * قرارداد موتور ظرف تزریق وابستگی (005-container).
 *
 * اتصال/حل‌وفصل متقارن با singleton و خود-سیم‌کشی سازنده.
 * مرجع: tavaan/02-موتورها/01-هسته/005-container/04-public-api.md
 */
interface ContainerContract extends EngineContract
{
    /** سلامت موتور پس از بوت (شواهد سبز دروازهٔ CI). */
    public function isHealthy(): bool;
}
