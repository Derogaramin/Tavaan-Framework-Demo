<?php

declare(strict_types=1);

namespace Tavaan\Engines\OrmCore;

/**
 * قرارداد گزینه‌های موتور ORM Core (scaffolding فاز مهاجرت).
 */
interface OrmCoreEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
