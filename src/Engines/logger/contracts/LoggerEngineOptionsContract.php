<?php

declare(strict_types=1);

namespace Tavaan\Engines\Logger;

/**
 * قرارداد گزینه‌های موتور Logger (scaffolding فاز مهاجرت).
 */
interface LoggerEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
