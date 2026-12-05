<?php

declare(strict_types=1);

namespace Tavaan\Engines\Metrics;

/**
 * قرارداد گزینه‌های موتور Metrics (scaffolding فاز مهاجرت).
 */
interface MetricsEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
