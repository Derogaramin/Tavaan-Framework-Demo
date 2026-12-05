<?php

declare(strict_types=1);

namespace Tavaan\Engines\Worker;

/**
 * قرارداد گزینه‌های موتور Worker (scaffolding فاز مهاجرت).
 */
interface WorkerEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
