<?php

declare(strict_types=1);

namespace Tavaan\Engines\Migration;

/**
 * قرارداد گزینه‌های موتور Migration (scaffolding فاز مهاجرت).
 */
interface MigrationEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
