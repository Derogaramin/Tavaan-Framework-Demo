<?php

declare(strict_types=1);

namespace Tavaan\Engines\Tracer;

/**
 * قرارداد گزینه‌های موتور Tracer (scaffolding فاز مهاجرت).
 */
interface TracerEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
