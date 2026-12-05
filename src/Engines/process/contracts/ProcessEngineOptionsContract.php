<?php

declare(strict_types=1);

namespace Tavaan\Engines\Process;

/**
 * قرارداد گزینه‌های موتور Process (scaffolding فاز مهاجرت).
 */
interface ProcessEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
