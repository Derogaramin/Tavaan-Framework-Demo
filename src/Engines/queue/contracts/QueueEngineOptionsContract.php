<?php

declare(strict_types=1);

namespace Tavaan\Engines\Queue;

/**
 * قرارداد گزینه‌های موتور Queue (scaffolding فاز مهاجرت).
 */
interface QueueEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
