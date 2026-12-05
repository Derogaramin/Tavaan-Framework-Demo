<?php

declare(strict_types=1);

namespace Tavaan\Engines\Profiler;

/**
 * قرارداد گزینه‌های موتور Profiler (scaffolding فاز مهاجرت).
 */
interface ProfilerEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
