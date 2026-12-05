<?php

declare(strict_types=1);

namespace Tavaan\Engines\SoftDelete;

/**
 * قرارداد گزینه‌های موتور Soft Delete (scaffolding فاز مهاجرت).
 */
interface SoftDeleteEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
