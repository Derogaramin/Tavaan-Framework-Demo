<?php

declare(strict_types=1);

namespace Tavaan\Engines\Scheduler;

/**
 * قرارداد گزینه‌های موتور Scheduler (scaffolding فاز مهاجرت).
 */
interface SchedulerEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
