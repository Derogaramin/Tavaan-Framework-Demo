<?php

declare(strict_types=1);

namespace Tavaan\Engines\Debug;

/**
 * قرارداد گزینه‌های موتور Debug (scaffolding فاز مهاجرت).
 */
interface DebugEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
