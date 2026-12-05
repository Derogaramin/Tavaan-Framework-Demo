<?php

declare(strict_types=1);

namespace Tavaan\Core\Contracts\Kernel;

use Tavaan\Core\Contracts\EngineContract;

/**
 * قرارداد موتور مدیریت خطا (001-errorhandler).
 *
 * مدیریت خطای مرکزی؛ تبدیل خطاهای خام PHP به TavaanException؛ بدون silent failure.
 * مرجع: tavaan/02-موتورها/01-هسته/001-errorhandler/04-public-api.md
 */
interface ErrorhandlerContract extends EngineContract
{
    /** سلامت موتور پس از بوت (شواهد سبز دروازهٔ CI). */
    public function isHealthy(): bool;
}
