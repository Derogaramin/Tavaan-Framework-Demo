<?php

declare(strict_types=1);

namespace Tavaan\Engines\SecurityMonitor;

/**
 * قرارداد گزینه‌های موتور Security Monitor (scaffolding فاز مهاجرت).
 */
interface SecurityMonitorEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
